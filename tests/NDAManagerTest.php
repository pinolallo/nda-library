<?php

namespace PINO\NDA\Tests;

use PHPUnit\Framework\TestCase;
use PINO\NDA\Manager\NDAManager;
use PINO\NDA\Core\Party;
use PINO\NDA\Core\Project;
use PINO\NDA\Core\NDAgreement;
use PINO\NDA\Core\ConfidentialInformation;
use PINO\NDA\Core\Violation;
use DateTime;

/**
 * Test Suite per PINO NDA Library
 */
class NDAManagerTest extends TestCase
{
    private NDAManager $manager;
    private Party $client;
    private Project $project;

    protected function setUp(): void
    {
        $this->manager = new NDAManager();
        
        $this->client = new Party(
            'Test Corporation S.r.l.',
            'Via Test, 1',
            'Milano',
            'MI',
            '12345678901',
            '123456',
            'Milano',
            'Test Admin'
        );
        
        $this->project = new Project(
            'Test API Integration',
            'Test project for API integration'
        );
    }

    public function testCreateAgreement(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        
        $this->assertInstanceOf(NDAgreement::class, $agreement);
        $this->assertEquals(NDAgreement::STATUS_DRAFT, $agreement->getStatus());
        $this->assertStringStartsWith('NDA-', $agreement->getId());
    }

    public function testSignAgreement(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        $this->manager->signAgreement($agreement->getId());
        
        $this->assertEquals(NDAgreement::STATUS_ACTIVE, $agreement->getStatus());
        $this->assertInstanceOf(DateTime::class, $agreement->getSignatureDate());
        $this->assertInstanceOf(DateTime::class, $agreement->getExpirationDate());
    }

    public function testAgreementDuration(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        $this->manager->signAgreement($agreement->getId());
        
        $signDate = $agreement->getSignatureDate();
        $expDate = $agreement->getExpirationDate();
        
        $interval = $signDate->diff($expDate);
        
        // Verifica 24 mesi
        $this->assertEquals(24, $interval->m + ($interval->y * 12));
    }

    public function testValidPartyVAT(): void
    {
        $this->expectNotToPerformAssertions();
        
        new Party(
            'Valid Company',
            'Via Test, 1',
            'Milano',
            'MI',
            '12345678901', // VAT valido (11 cifre)
            '123',
            'Milano',
            'Admin'
        );
    }

    public function testInvalidPartyVAT(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        
        new Party(
            'Invalid Company',
            'Via Test, 1',
            'Milano',
            'MI',
            '123', // VAT invalido
            '123',
            'Milano',
            'Admin'
        );
    }

    public function testAddConfidentialInformation(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        
        $info = new ConfidentialInformation(
            'Test Info',
            'Test Description',
            ConfidentialInformation::CATEGORY_TECHNICAL,
            ConfidentialInformation::FORMAT_ELECTRONIC,
            Party::createPINO()
        );
        
        $this->manager->addConfidentialInfo($agreement->getId(), $info);
        
        $this->assertCount(1, $agreement->getConfidentialInformation());
    }

    public function testReportViolation(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        $this->manager->signAgreement($agreement->getId());
        
        $violation = new Violation(
            $agreement,
            Violation::TYPE_UNAUTHORIZED_DISCLOSURE,
            'Test violation',
            Violation::SEVERITY_MEDIUM,
            $this->client
        );
        
        $this->manager->reportViolation($agreement->getId(), $violation);
        
        $this->assertCount(1, $agreement->getViolations());
    }

    public function testViolationRequiresLegalAction(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        
        $criticalViolation = new Violation(
            $agreement,
            Violation::TYPE_UNAUTHORIZED_DISCLOSURE,
            'Critical violation',
            Violation::SEVERITY_CRITICAL,
            $this->client
        );
        
        $this->assertTrue($criticalViolation->requiresLegalAction());
        
        $lowViolation = new Violation(
            $agreement,
            Violation::TYPE_UNAUTHORIZED_USE,
            'Low violation',
            Violation::SEVERITY_LOW,
            $this->client
        );
        
        $this->assertFalse($lowViolation->requiresLegalAction());
    }

    public function testGetActiveAgreements(): void
    {
        $agreement1 = $this->manager->createAgreement($this->client, $this->project);
        $this->manager->signAgreement($agreement1->getId());
        
        $client2 = new Party(
            'Another Corp',
            'Via Test, 2',
            'Roma',
            'RM',
            '98765432109',
            '654321',
            'Roma',
            'Another Admin'
        );
        
        $agreement2 = $this->manager->createAgreement($client2, $this->project);
        // Non firmato
        
        $activeAgreements = $this->manager->getActiveAgreements();
        
        $this->assertCount(1, $activeAgreements);
    }

    public function testStatistics(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        $this->manager->signAgreement($agreement->getId());
        
        $stats = $this->manager->generateStatistics();
        
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_agreements', $stats);
        $this->assertArrayHasKey('active_agreements', $stats);
        $this->assertEquals(1, $stats['total_agreements']);
        $this->assertEquals(1, $stats['active_agreements']);
    }

    public function testFindAgreementsByClient(): void
    {
        $this->manager->createAgreement($this->client, $this->project);
        
        $results = $this->manager->findAgreementsByClient('Test Corporation');
        
        $this->assertCount(1, $results);
        
        $noResults = $this->manager->findAgreementsByClient('Nonexistent');
        
        $this->assertCount(0, $noResults);
    }

    public function testProjectLifecycle(): void
    {
        $project = new Project('Test Project');
        
        $this->assertEquals(Project::STATUS_PLANNED, $project->getStatus());
        
        $project->start();
        $this->assertEquals(Project::STATUS_IN_PROGRESS, $project->getStatus());
        
        $project->complete();
        $this->assertEquals(Project::STATUS_COMPLETED, $project->getStatus());
        $this->assertTrue($project->isCompleted());
    }

    public function testConfidentialInformationExclusion(): void
    {
        $info = new ConfidentialInformation(
            'Public Info',
            'Already public',
            ConfidentialInformation::CATEGORY_OTHER,
            ConfidentialInformation::FORMAT_WRITTEN,
            Party::createPINO()
        );
        
        $this->assertTrue($info->isConfidential());
        
        $info->exclude(
            ConfidentialInformation::EXCLUSION_PUBLIC_DOMAIN,
            'Information is now public'
        );
        
        $this->assertFalse($info->isConfidential());
    }

    public function testViolationLifecycle(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        
        $violation = new Violation(
            $agreement,
            Violation::TYPE_UNAUTHORIZED_DISCLOSURE,
            'Test',
            Violation::SEVERITY_MEDIUM,
            $this->client
        );
        
        $this->assertEquals(Violation::STATUS_REPORTED, $violation->getStatus());
        
        $violation->startInvestigation();
        $this->assertEquals(Violation::STATUS_UNDER_INVESTIGATION, $violation->getStatus());
        
        $violation->confirm(1000.00);
        $this->assertEquals(Violation::STATUS_CONFIRMED, $violation->getStatus());
        $this->assertEquals(1000.00, $violation->getEstimatedDamage());
        
        $violation->resolve('Resolved via settlement');
        $this->assertEquals(Violation::STATUS_RESOLVED, $violation->getStatus());
        $this->assertNotNull($violation->getResolutionDate());
    }

    public function testPINOFactoryMethod(): void
    {
        $pino = Party::createPINO();
        
        $this->assertEquals('PINO srl', $pino->getCompanyName());
        $this->assertEquals('05950330968', $pino->getVatNumber());
        $this->assertEquals('Matteo Zanoni', $pino->getLegalRepresentative());
        $this->assertTrue($pino->isProprietary());
    }

    public function testExportData(): void
    {
        $agreement = $this->manager->createAgreement($this->client, $this->project);
        $this->manager->signAgreement($agreement->getId());
        
        $export = $this->manager->exportData();
        
        $this->assertIsArray($export);
        $this->assertArrayHasKey('agreements', $export);
        $this->assertArrayHasKey('statistics', $export);
        $this->assertArrayHasKey('export_date', $export);
    }
}
