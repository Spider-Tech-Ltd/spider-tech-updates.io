<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use EnrollmentModel;
use AssessmentModel;
use Router;

class LmsEngineTest extends TestCase
{
    public function testProgressCalculationIsDeterministicAndBounded(): void
    {
        $this->assertSame(0, EnrollmentModel::calculateProgressPercent(0, 0, 0, 0));
        $this->assertSame(50, EnrollmentModel::calculateProgressPercent(5, 10, 0, 0));
        $this->assertSame(75, EnrollmentModel::calculateProgressPercent(6, 6, 0, 2));
        $this->assertSame(100, EnrollmentModel::calculateProgressPercent(10, 6, 3, 2));
    }

    public function testAssessmentServerSideGradingAccuracy(): void
    {
        $questions = [
            ['id' => 10, 'correct_option_index' => 2, 'points' => 1, 'explanation' => 'Availability'],
            ['id' => 11, 'correct_option_index' => 1, 'points' => 1, 'explanation' => 'Email reset links'],
            ['id' => 12, 'correct_option_index' => 0, 'points' => 2, 'explanation' => 'MFA'],
        ];

        // 3 of 4 points = 75% >= 70% pass
        $pass = AssessmentModel::gradeAnswers($questions, [10 => '2', 11 => '0', 12 => '0'], 70);
        $this->assertSame(3, $pass['score_points']);
        $this->assertSame(4, $pass['max_points']);
        $this->assertSame(75.0, $pass['score_percent']);
        $this->assertTrue($pass['passed']);

        // Tampered / missing / non-numeric answers fail safely
        $fail = AssessmentModel::gradeAnswers($questions, [10 => 'invalid', 11 => null], 70);
        $this->assertSame(0, $fail['score_points']);
        $this->assertFalse($fail['passed']);
    }

    public function testSeededCurriculaPreserveProvenanceAndIntegrity(): void
    {
        require_once ROOT_PATH . '/database/seeders/seed_training_platform_courses.php';
        $courses = \getTrainingPlatformCoursesSeedData();

        $this->assertCount(3, $courses);
        $bySlug = [];
        foreach ($courses as $c) {
            $bySlug[$c['slug']] = $c;
            $this->assertNotEmpty($c['modules']);
            foreach ($c['modules'] as $m) {
                $this->assertNotEmpty($m['lessons']);
                foreach ($m['lessons'] as $l) {
                    if (!empty($l['assessment'])) {
                        foreach ($l['assessment']['questions'] as $q) {
                            $this->assertGreaterThanOrEqual(2, count($q['options']));
                            $this->assertArrayHasKey($q['correct_index'], $q['options']);
                        }
                    }
                }
            }
        }

        $this->assertSame('notebooklm_verified', $bySlug['cybersecurity-foundations']['source']);
        $this->assertCount(6, $bySlug['cybersecurity-foundations']['modules']);
        $this->assertCount(24, $bySlug['cybersecurity-foundations']['glossary']);

        $this->assertSame('notebooklm_verified', $bySlug['data-analysis-foundations']['source']);
        $this->assertCount(6, $bySlug['data-analysis-foundations']['modules']);
        $this->assertCount(20, $bySlug['data-analysis-foundations']['glossary']);

        $this->assertSame('spidertech_odin_aligned', $bySlug['web-development']['source']);
        $this->assertSame('Web Development Foundations', $bySlug['web-development']['name']);
        $this->assertCount(8, $bySlug['web-development']['modules']);
        $this->assertCount(24, $bySlug['web-development']['glossary']);
    }

    public function testRouterPreservesExistingTrainingRoutesAlongsideSlugRoute(): void
    {
        $router = new Router();
        $router->addRoute('trainings', 'TrainingController', 'index');
        $router->addRoute('trainings/detail', 'TrainingController', 'detail');
        $router->addRoute('trainings/register', 'TrainingController', 'register');
        $router->addRoute('trainings/payment/callback', 'TrainingController', 'paymentCallback');
        $router->addRoute('trainings/{slug}', 'TrainingController', 'detailBySlug');
        $router->addRoute('student/dashboard', 'StudentController', 'dashboard');

        $ref = new \ReflectionProperty(Router::class, 'routes');
        $ref->setAccessible(true);
        $registered = $ref->getValue($router);

        $this->assertArrayHasKey('trainings/detail', $registered);
        $this->assertArrayHasKey('trainings/payment/callback', $registered);
        $this->assertArrayHasKey('trainings/{slug}', $registered);
        $this->assertSame('detailBySlug', $registered['trainings/{slug}']['action']);
        $this->assertSame('dashboard', $registered['student/dashboard']['action']);
    }
}
