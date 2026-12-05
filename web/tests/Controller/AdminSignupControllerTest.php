<?php

namespace App\Tests\Controller;

use App\Entity\Admin;
use App\Entity\EarlyAccessSignup;
use App\Enum\Platform;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminSignupControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Keeps one kernel, so the test and the requests share the same entity manager.
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->createQuery('DELETE FROM '.EarlyAccessSignup::class)->execute();
        $this->em->createQuery('DELETE FROM '.Admin::class)->execute();
        $this->em->clear();

        foreach ([['Camille', 'camille@example.com', Platform::Android], ['Lou', 'lou@example.com', Platform::Ios]] as [$name, $email, $platform]) {
            $this->em->persist((new EarlyAccessSignup())->setFirstName($name)->setEmail($email)->setPlatform($platform));
        }
        $this->em->flush();
    }

    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/admin/inscrits');

        $this->assertResponseRedirects('/admin/connexion');
    }

    public function testAdminCanLogInWithThePasswordAndSeeTheSignups(): void
    {
        $admin = (new Admin())->setEmail('admin@example.com');
        $hasher = static::getContainer()->get('security.user_password_hasher');
        $admin->setPassword($hasher->hashPassword($admin, 'test-password-123'));
        $this->em->persist($admin);
        $this->em->flush();

        $this->client->request('GET', '/admin/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'admin@example.com', '_password' => 'test-password-123']);
        $this->client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Inscrits');
        $this->assertSelectorCount(2, 'tbody tr');
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->client->request('GET', '/admin/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'nobody@example.com', '_password' => 'wrong-password']);
        $this->client->followRedirect();

        $this->assertSelectorExists('.form-errors');
    }

    public function testFilterByPlatform(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/inscrits?platform=ios');

        $this->assertSelectorCount(1, 'tbody tr');
        $this->assertSelectorTextContains('tbody', 'lou@example.com');
    }

    public function testSearchByEmail(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/inscrits?q=CAMILLE');

        $this->assertSelectorCount(1, 'tbody tr');
        $this->assertSelectorTextContains('tbody', 'camille@example.com');
    }

    public function testCsvExport(): void
    {
        $this->logIn();
        $this->client->request('GET', '/admin/inscrits/export.csv');

        $this->assertResponseHeaderSame('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $this->client->getInternalResponse()->getContent();
        $this->assertStringContainsString('camille@example.com', $csv);
        $this->assertStringContainsString('lou@example.com', $csv);
    }

    public function testDelete(): void
    {
        $this->logIn();
        $crawler = $this->client->request('GET', '/admin/inscrits?q=lou');
        $this->client->submit($crawler->selectButton('Supprimer')->form());

        $this->assertResponseRedirects('/admin/inscrits?q=lou', 303);
        $this->assertSame(1, $this->em->getRepository(EarlyAccessSignup::class)->count([]));
        $this->assertNull($this->em->getRepository(EarlyAccessSignup::class)->findOneBy(['email' => 'lou@example.com']));
    }

    public function testDeleteWithoutCsrfTokenIsRefused(): void
    {
        $this->logIn();
        $id = $this->em->getRepository(EarlyAccessSignup::class)->findOneBy(['email' => 'lou@example.com'])->getId();
        $this->client->request('POST', "/admin/inscrits/$id/supprimer");

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(2, $this->em->getRepository(EarlyAccessSignup::class)->count([]));
    }

    public function testMarkAsInvitedThenCancel(): void
    {
        $admin = $this->logIn();
        $crawler = $this->client->request('GET', '/admin/inscrits?q=lou');
        $this->client->submit($crawler->selectButton('Marquer invité·e')->form());

        $this->assertResponseRedirects('/admin/inscrits?q=lou', 303);
        $lou = $this->findSignup('lou@example.com');
        $this->assertTrue($lou->isInvited());
        $this->assertSame($admin->getId(), $lou->getInvitedBy()->getId());

        $crawler = $this->client->followRedirect();
        $this->assertSelectorTextContains('.status', 'Invité·e');
        $this->client->submit($crawler->selectButton('Annuler l’invitation')->form());

        $this->assertResponseRedirects('/admin/inscrits?q=lou', 303);
        $this->assertFalse($this->findSignup('lou@example.com')->isInvited());
        $this->assertNull($this->findSignup('lou@example.com')->getInvitedBy());
    }

    public function testInvitationWithoutCsrfTokenIsRefused(): void
    {
        $this->logIn();
        $id = $this->findSignup('lou@example.com')->getId();
        $this->client->request('POST', "/admin/inscrits/$id/invitation");

        $this->assertResponseStatusCodeSame(403);
        $this->assertFalse($this->findSignup('lou@example.com')->isInvited());
    }

    public function testFilterByStatusAndExportShowsInvitation(): void
    {
        $admin = $this->logIn();
        $this->findSignup('lou@example.com')->markInvited($admin);
        $this->em->flush();

        $this->client->request('GET', '/admin/inscrits?status=invites');
        $this->assertSelectorCount(1, 'tbody tr');
        $this->assertSelectorTextContains('tbody', 'lou@example.com');

        $this->client->request('GET', '/admin/inscrits?status=a-inviter');
        $this->assertSelectorCount(1, 'tbody tr');
        $this->assertSelectorTextContains('tbody', 'camille@example.com');

        $this->client->request('GET', '/admin/inscrits/export.csv?status=invites');
        $csv = $this->client->getInternalResponse()->getContent();
        $this->assertStringContainsString('admin@example.com', $csv);
        $this->assertStringNotContainsString('camille@example.com', $csv);
    }

    public function testDeletingAnAdminKeepsTheInvitedSignup(): void
    {
        $admin = (new Admin())->setEmail('old-admin@example.com')->setPassword('unused');
        $this->em->persist($admin);
        $this->findSignup('lou@example.com')->markInvited($admin);
        $this->em->flush();

        $this->em->remove($admin);
        $this->em->flush();
        $this->em->clear();

        $lou = $this->findSignup('lou@example.com');
        $this->assertNotNull($lou);
        $this->assertTrue($lou->isInvited());
        $this->assertNull($lou->getInvitedBy());
    }

    /**
     * Reads the row again: the request ran in another kernel, so this entity manager may hold a stale copy.
     */
    private function findSignup(string $email): ?EarlyAccessSignup
    {
        return $this->em->getRepository(EarlyAccessSignup::class)->findOneBy(['email' => $email]);
    }

    private function logIn(): Admin
    {
        $admin = (new Admin())->setEmail('admin@example.com')->setPassword('unused');
        $this->em->persist($admin);
        $this->em->flush();
        $this->client->loginUser($admin);

        return $admin;
    }
}
