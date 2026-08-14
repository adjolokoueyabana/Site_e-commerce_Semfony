<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminSecurityTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();

        $this->client = static::createClient();

        $this->entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $this->clearUsers();
    }

    private function clearUsers(): void
    {
        $connection = $this->entityManager->getConnection();

        $connection->executeStatement(
            'SET FOREIGN_KEY_CHECKS = 0'
        );

        $connection->executeStatement(
            'DELETE FROM order_item'
        );

        $connection->executeStatement(
            'DELETE FROM `order`'
        );

        $connection->executeStatement(
            'DELETE FROM user'
        );

        $connection->executeStatement(
            'SET FOREIGN_KEY_CHECKS = 1'
        );
    }

    private function createUser(
        string $email,
        array $roles = ['ROLE_USER']
    ): User {
        $passwordHasher = static::getContainer()->get(
            UserPasswordHasherInterface::class
        );

        $user = new User();

        $user
            ->setName('Utilisateur test')
            ->setEmail($email)
            ->setDeliveryAddress('1 rue du Test')
            ->setRoles($roles)
            ->setIsVerified(true);

        $user->setPassword(
            $passwordHasher->hashPassword(
                $user,
                'Test123!'
            )
        );

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function testAnonymousUserCannotAccessAdmin(): void
    {
        $this->client->request(
            'GET',
            '/admin/products'
        );

        /*
         * Un visiteur non connecté doit être redirigé
         * vers la page de connexion.
         */
        $this->assertResponseRedirects(
            '/login'
        );
    }

    public function testRegularUserCannotAccessAdmin(): void
    {
        $user = $this->createUser(
            'user@test.local',
            ['ROLE_USER']
        );

        $this->client->loginUser($user);

        $this->client->request(
            'GET',
            '/admin/products'
        );

        /*
         * L'utilisateur est connecté,
         * mais n'a pas ROLE_ADMIN.
         */
        $this->assertResponseStatusCodeSame(
            403
        );
    }

    public function testAdminUserCanAccessAdmin(): void
    {
        $admin = $this->createUser(
            'admin@test.local',
            ['ROLE_ADMIN']
        );

        $this->client->loginUser($admin);

        $this->client->request(
            'GET',
            '/admin/products'
        );

        /*
         * L'administrateur doit pouvoir
         * accéder normalement au back-office.
         */
        $this->assertResponseIsSuccessful();

        $this->assertStringContainsString(
            'Back-office',
            (string) $this->client
                ->getResponse()
                ->getContent()
        );

        $this->assertStringContainsString(
            'Gestion des produits',
            (string) $this->client
                ->getResponse()
                ->getContent()
        );
    }
}