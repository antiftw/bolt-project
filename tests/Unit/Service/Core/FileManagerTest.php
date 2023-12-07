<?php

use App\Service\Core\FileManager;
use Bolt\Configuration\Config;
use Bolt\Factory\MediaFactory;
use Bolt\Twig\TextExtension;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\FileBag;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Tightenco\Collect\Support\Collection;

beforeEach(function () {
    $this->mockUploadedFile = Mockery::mock(UploadedFile::class);
    $this->mockUploadedFile->shouldReceive('getClientOriginalName')->andReturn('avatar.png');
    $this->mockUploadedFile->shouldReceive('getMimeType')->andReturn('image/png');
    $this->mockUploadedFile->shouldReceive('getSize')->andReturn(1);
    $this->mockUploadedFile->shouldReceive('getPathname')->andReturn('/tmp/avatar.png');
    $this->mockUploadedFile->shouldReceive('getError')->andReturn(0);

    $this->mockMediaFactory = Mockery::mock(MediaFactory::class);
    $this->mockEntityManager = Mockery::mock(EntityManagerInterface::class);
    $this->mockConfig = Mockery::mock(Config::class);
    $this->mockTextExtension = Mockery::mock(TextExtension::class);
    $this->mockFileSystem = Mockery::mock(Filesystem::class);
    $this->mockCache = Mockery::mock(TagAwareCacheInterface::class);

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
    $this->validFileBag = new FileBag([
            'thumbnail' => new UploadedFile(
                $this->testFile,
                $this->filename,
                'image/png',
                null,
                true
            )]
    );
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

it('should fail to upload when MediaFactory throws inside createFromFilename', function () {
    $this->mockMediaFactory->shouldReceive('createFromFilename')->andThrow(new \Exception('Something went wrong'));
    $this->mockConfig->shouldReceive('getPath')->andReturn('/tmp');

    $mockCollection = Mockery::mock(Collection::class);
    $mockCollection->shouldReceive('toArray')->andReturn(['image/png']);

    $this->mockConfig->shouldReceive('getMediaTypes')->andReturn($mockCollection);
    $fm = new FileManager(
        $this->mockMediaFactory,
        $this->mockEntityManager,
        $this->getContainer()->get(Config::class),
        $this->getContainer()->get(TextExtension::class),
        $this->mockFileSystem,
        $this->getContainer()->get(TagAwareCacheInterface::class)
    );

    $request = new Request();
    $request->query = new InputBag([
        'location' => 'files',
        'path' => 'avatars',
    ]);

    $request->files = $this->validFileBag;

    $response = $fm->handleUpload($request);
    expect($response)->toBeInstanceOf(JsonResponse::class)
        ->and($response->getStatusCode())->toBe(Response::HTTP_BAD_REQUEST);
})->throws('Something went wrong');
