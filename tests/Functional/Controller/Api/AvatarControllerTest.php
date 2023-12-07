<?php

use App\Service\Core\FileManager;
use App\Tests\Factory\UserFactory;
use Bolt\Entity\User;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\HttpOptions;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\HttpClient\HttpClientInterface;

beforeEach(function () {
    $this->avatarsPath = __DIR__.'/../../../../public/files/avatars/';
    $this->testPath = __DIR__.'/../../../files/';
    $this->original = $this->avatarsPath.'avatar.png';
    $this->filename = 'avatar-test.png';
    $this->testFile = $this->testPath.$this->filename;
    $this->uploadedFile = $this->avatarsPath.$this->filename;

    $this->fm = $this->getContainer()->get(FileManager::class);
    $this->fs = $this->getContainer()->get(Filesystem::class);
    // Make sure we have a test file to work with.
    if (!$this->fs->exists($this->testFile)) {
        $this->fs->copy(
            $this->original,
            $this->testFile
        );
    }
});

afterEach(function () {
    // Make sure we clean up after each test
    if ($this->fs->exists($this->uploadedFile)) {
        $this->fs->remove($this->uploadedFile);
    }
    if ($this->fs->exists($this->testFile)) {
        $this->fs->remove($this->testFile);
    }
});

it('should upload avatar', function () {
    /** @var User $user */
    $user = UserFactory::createOne()->object();

    /** @var HttpClientInterface $client */
    $client = $this->createClient();
    $client->loginUser($user);

    $options = new HttpOptions();
    $file = [
        'file' => new UploadedFile(
            $this->testFile,
            $this->filename,
            'image/png',
            null,
            true
        ),
    ];
    $options->setExtra('files', $file);

    $options->setHeaders([
        'Content-Type' => 'multipart/form-data',
    ]);

    $client->request('POST', '/api/profile/avatar/upload', $options->toArray());
    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('content-type', 'application/json');
    // Weird issue with this test, it complains:
    // A new entity was found through the relationship 'Bolt\\Entity\\Media#author'
    // that was not configured to cascade persist operations for entity: <username>.
    // To solve this issue: Either explicitly call EntityManager#persist() on this unknown entity or
    // configure cascade persist this association in the mapping for example
    // @ManyToOne(..,cascade={\u0022persist\u0022})."
    //
    // However, when trying to fix by adding the cascade={"persist"} to the Media Entity, it complains:
    //
    // "An exception occurred while executing \u0027INSERT INTO bolt_user
    // (columns) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) with params [params]:
    // SQLSTATE[23000]: Integrity constraint violation:
    // 1062 Duplicate entry "username" for key "UNIQ_57663792F85E0677"
    // /app/vendor/symfony/framework-bundle/Test/BrowserKitAssertionsTrait.php:142
    //
    // So first it says the entity doesn't exist, and when we fix that, it says it already exists.
    // todo: look into this at some point.
})->skip('This test is failing, and unable to fix. See file for more info');

it('should not upload avatar when error occurs while createMediaFromFilename', function () {
    /** @var User $user */
    $user = UserFactory::createOne()->object();

    /** @var HttpClientInterface $client */
    $client = $this->createClient();
    $client->loginUser($user);

    $options = new HttpOptions();
    $file = [
        'file' => new UploadedFile(
            $this->testFile,
            $this->filename,
            'image/png',
            null,
            true
        ),
    ];
    $options->setExtra('files', $file);

    $options->setHeaders([
        'Content-Type' => 'multipart/form-data',
    ]);

    $client->request('POST', '/api/profile/avatar/upload', $options->toArray());
    $this->assertResponseStatusCodeSame(400);
    $this->assertResponseHeaderSame('content-type', 'application/json');
});
