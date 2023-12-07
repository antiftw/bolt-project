<?php

namespace App\Tests\_helpers;

use Doctrine\ORM\EntityManager;
use Faker\Factory;
use Faker\Generator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

class DatabaseAwareTestCase extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    protected EntityManager|null $em;
    protected Generator|null $faker;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel([
            'environment' => 'test',
            'debug' => false,
        ]);

        $this->em = self::getContainer()->get('doctrine')->getManager();
        $this->faker = Factory::create();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
        // avoid memory leaks
        $this->em = null;
        $this->faker = null;
    }
}
