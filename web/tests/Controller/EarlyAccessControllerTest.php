<?php

namespace App\Tests\Controller;

use App\Entity\EarlyAccessSignup;
use App\Enum\Platform;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class EarlyAccessControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->createQuery('DELETE FROM '.EarlyAccessSignup::class)->execute();
    }

    public function testSignupIsSavedAndConfirmationEmailIsSent(): void
    {
        $this->submit('Camille', 'Camille.Test@Example.com');

        $this->assertResponseRedirects('/early-access/merci', 303);

        $signup = $this->em->getRepository(EarlyAccessSignup::class)->findOneBy(['email' => 'camille.test@example.com']);
        $this->assertNotNull($signup);
        $this->assertSame(Platform::Android, $signup->getPlatform());

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'camille.test@example.com');
        $this->assertEmailHtmlBodyContains($email, 'Merci Camille');
        $this->assertEmailTextBodyContains($email, '#1');

        $this->client->followRedirect();
        $this->assertSelectorTextContains('h1', 'Merci Camille');
        $this->assertSelectorTextContains('.lead', 'camille.test@example.com');
    }

    public function testSameEmailCannotSignUpTwice(): void
    {
        $this->submit('Camille', 'camille.test@example.com');
        $this->submit('Camille', 'CAMILLE.test@example.com');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.field ul li', 'déjà inscrite');
        $this->assertSame(1, $this->em->getRepository(EarlyAccessSignup::class)->count([]));
    }

    public function testInvalidFormSendsNoEmail(): void
    {
        $this->client->request('GET', '/early-access');
        $this->client->submitForm('Je réserve ma place');

        $this->assertResponseStatusCodeSame(422);
        $this->assertEmailCount(0);
    }

    private function submit(string $firstName, string $email): void
    {
        $this->client->request('GET', '/early-access');
        $this->client->submitForm('Je réserve ma place', [
            'early_access[firstName]' => $firstName,
            'early_access[email]' => $email,
            'early_access[platform]' => 'android',
            'early_access[consent]' => true,
        ]);
    }
}
