<?php

namespace App\DataFixtures;

use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use App\Entity\Advice;
use App\DataFixtures\AdviceData;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        UserFactory::createOne([
            'username' => 'admin',
            'roles' => ['ROLE_ADMIN'],
            'password' => password_hash('password', PASSWORD_DEFAULT),
            'postCode' => '75001'

        ]);
        // Load user data using UserFactory
        UserFactory::createMany(5);

        // Load advice data from AdviceData class
        foreach (AdviceData::ADVICES as $data) {
            $advice = new Advice();
            $advice->setMonths($data['months']);
            $advice->setDescription($data['description']);

            $manager->persist($advice);
        }

        $manager->flush();
    }
}
