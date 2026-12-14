<?php

namespace App\Tests\Functional;

use App\Entity\Issue;
use App\Entity\IssueCategory;

final class CategoryTest extends AppWebTestCase
{
    private function deleteCategory(IssueCategory $category): void
    {
        $crawler = $this->client->request('GET', '/admin/category');
        $form = $crawler->filter('form[action="/admin/category/'.$category->getId().'/delete"]')->form();
        $this->client->submit($form);
    }

    public function testUnusedCategoryIsDeleted(): void
    {
        $this->createModerator();
        $category = $this->createCategory('Éclairage');
        $this->adminLogin('moderateur@velo-cite.org');

        $this->deleteCategory($category);

        self::assertResponseRedirects('/admin/category');
        self::assertSame(0, $this->em->getRepository(IssueCategory::class)->count([]));
    }

    public function testUsedCategoryIsArchivedAndHiddenFromApp(): void
    {
        $this->createModerator();
        $category = $this->createCategory('Chantiers');
        $this->createCategory('Stationnement vélo');
        $issue = $this->createIssue($category);
        $this->adminLogin('moderateur@velo-cite.org');

        $this->deleteCategory($category);

        self::assertResponseRedirects('/admin/category');
        $category = $this->reload($category);
        self::assertTrue($category->isArchived());
        self::assertSame($category->getId(), $this->em->find(Issue::class, $issue->getId())->getCategory()->getId());

        $data = $this->jsonRequest('GET', '/api/issue_categories');
        self::assertSame(['Stationnement vélo'], array_column($data['member'], 'libelle'));
    }

    public function testArchivedCategoryCannotBeUsedForNewIssue(): void
    {
        $category = $this->createCategory('Chantiers');
        $category->archive();
        $this->em->flush();

        $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Barrière',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
        ], contentType: 'application/ld+json');

        self::assertResponseStatusCodeSame(422);
    }

    public function testDeleteRequiresValidCsrfToken(): void
    {
        $this->createModerator();
        $category = $this->createCategory('Éclairage');
        $this->adminLogin('moderateur@velo-cite.org');

        $this->client->request('POST', '/admin/category/'.$category->getId().'/delete', ['_token' => 'invalide']);

        self::assertSame(1, $this->em->getRepository(IssueCategory::class)->count([]));
    }

    public function testOrganisationUserCannotDeleteCategory(): void
    {
        $this->createOrganisationUser();
        $category = $this->createCategory('Éclairage');
        $this->adminLogin('agent@bordeaux-metropole.fr');

        $this->client->request('POST', '/admin/category/'.$category->getId().'/delete');

        self::assertResponseStatusCodeSame(403);
    }

    public function testCategoryHintIsExposedToTheApp(): void
    {
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/category/new');
        $this->client->submit($crawler->selectButton('Créer la catégorie')->form([
            'issue_category_created[libelle]' => 'Chantiers',
            'issue_category_created[hint]' => "Merci de penser à prendre en photo l'arrêté affiché sur la barrière.",
        ]));
        self::assertResponseRedirects('/admin/category');

        $data = $this->jsonRequest('GET', '/api/issue_categories');
        self::assertSame("Merci de penser à prendre en photo l'arrêté affiché sur la barrière.", $data['member'][0]['hint']);
    }
}
