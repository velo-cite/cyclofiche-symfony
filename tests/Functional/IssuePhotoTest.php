<?php

namespace App\Tests\Functional;

use App\Entity\Photo;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class IssuePhotoTest extends AppWebTestCase
{
    /**
     * @return array{id: int, photoUploadToken: string}
     */
    private function reportIssue(): array
    {
        $category = $this->createCategory();

        $issue = $this->jsonRequest('POST', '/api/issues', [
            'category' => '/api/issue_categories/'.$category->getId(),
            'description' => 'Barrières sur la piste',
            'location' => '44.8378,-0.5792',
            'city' => 'Bordeaux',
            'address' => '1 cours Victor Hugo',
            'firstname' => 'Jeanne',
            'lastname' => 'Vélo',
            'email' => 'jeanne@example.com',
        ], contentType: 'application/ld+json');
        $this->confirmReportByEmail();

        return $issue;
    }

    private function upload(int $issueId, string $token, string $fixture = 'photo.png'): array
    {
        $source = __DIR__.'/../fixtures/'.$fixture;
        $copy = sys_get_temp_dir().'/'.uniqid().'-'.$fixture;
        copy($source, $copy);

        $this->client->request('POST', '/api/issues/'.$issueId.'/photos', ['token' => $token], [
            'photo' => new UploadedFile($copy, $fixture, null, null, true),
        ], ['HTTP_ACCEPT' => 'application/json']);

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    public function testCreationReturnsUploadTokenOnlyToTheReporter(): void
    {
        $issue = $this->reportIssue();
        self::assertNotEmpty($issue['photoUploadToken']);

        $list = $this->jsonRequest('GET', '/api/issues');
        self::assertArrayNotHasKey('photoUploadToken', $list['member'][0]);
        self::assertArrayNotHasKey('email', $list['member'][0]);
    }

    public function testReporterCanAttachUpToThreePhotos(): void
    {
        $issue = $this->reportIssue();

        for ($i = 0; $i < 3; ++$i) {
            $photo = $this->upload($issue['id'], $issue['photoUploadToken']);
            self::assertResponseStatusCodeSame(201);
            self::assertStringStartsWith('/uploads/photos/', $photo['url']);
        }

        $this->upload($issue['id'], $issue['photoUploadToken']);
        self::assertResponseStatusCodeSame(422);

        $list = $this->jsonRequest('GET', '/api/issues');
        self::assertCount(3, $list['member'][0]['photos']);
        self::assertStringStartsWith('/uploads/photos/', $list['member'][0]['photos'][0]['url']);

        $photo = $this->em->getRepository(Photo::class)->findOneBy([]);
        self::assertFileExists(static::getContainer()->getParameter('app.photo_dir').'/'.basename($photo->getUrl()));
    }

    public function testWrongTokenIsRejected(): void
    {
        $issue = $this->reportIssue();

        $this->upload($issue['id'], 'mauvais-jeton');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->em->getRepository(Photo::class)->count([]));
    }

    public function testOnlyImagesAreAccepted(): void
    {
        $issue = $this->reportIssue();

        $this->upload($issue['id'], $issue['photoUploadToken'], 'not-an-image.txt');

        self::assertResponseStatusCodeSame(422);
    }

    public function testPhotosAreDisplayedInAdmin(): void
    {
        $issue = $this->reportIssue();
        $photo = $this->upload($issue['id'], $issue['photoUploadToken']);
        $this->createModerator();
        $this->adminLogin('moderateur@velo-cite.org');

        $crawler = $this->client->request('GET', '/admin/issue/'.$issue['id']);

        self::assertCount(1, $crawler->filter('img[src="'.$photo['url'].'"]'));
    }
}
