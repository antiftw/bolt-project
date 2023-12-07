<?php

use App\Service\Core\FileManager;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\FileBag;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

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
it('handle upload given png file', function () {
    // Arrange
    $request = new Request();
    $request->query = new InputBag([
        'location' => 'files',
        'path' => 'avatars',
    ]);

    $request->files = $this->validFileBag;

    // Act
    $response = $this->fm->handleUpload($request);

    // Assert
    expect($response)->toBeInstanceOf(JsonResponse::class)
        ->and($response->getStatusCode())->toBe(Response::HTTP_OK)
        ->and($response->getContent())->toBeString();
});

it('should give an error when trying to write outside of the project root', function () {
    // Arrange
    $request = new Request();
    $request->query = new InputBag([
        'location' => 'files',
        'path' => '../../../../../../etc/passwd',
    ]);
    $request->files = $this->validFileBag;

    // Act
    $response = $this->fm->handleUpload($request);

    // Assert
    expect($response)->toBeInstanceOf(JsonResponse::class)
        ->and($response->getStatusCode())->toBe(Response::HTTP_BAD_REQUEST)
        ->and($response->getContent())->toBe(
            json_encode([
                'error' => [
                    'message' => 'You are not allowed to do that.',
                ],
            ])
        );
});

it('should throw an error when trying to upload a file that is too large', function () {
    // Arrange
    $request = new Request();
    $request->query = new InputBag([
        'location' => 'files',
        'path' => 'avatars',
    ]);
    $mockFile = Mockery::mock(UploadedFile::class);
    $mockFile->shouldReceive('getClientOriginalName')->andReturn('avatar.png');
    $mockFile->shouldReceive('getMimeType')->andReturn('image/png');
    $mockFile->shouldReceive('getSize')->andReturn(1024 * 1024 * 3); // let filesize be 3MB
    $mockFile->shouldReceive('getPathname')->andReturn('/tmp/avatar.png');
    $mockFile->shouldReceive('getError')->andReturn(0);

    $request->files = new FileBag([
        'thumbnail' => $mockFile,
    ]);

    // Act
    $response = $this->fm->handleUpload($request);

    // Assert

    expect($response)->toBeInstanceOf(JsonResponse::class)
        ->and($response->getStatusCode())->toBe(Response::HTTP_BAD_REQUEST)
        ->and(json_decode($response->getContent())->error->message)->toContain(
            'Ensure the upload does <em><u>not</u></em> exceed the maximum filesize of <b>2 MB</b>',
        );
});

it('should fail when UploadHandler encounters errors', function () {
    // Arrange
    $request = new Request();
    $request->query = new InputBag([
        'location' => 'files',
        'path' => 'avatars',
    ]);
    $invalidFile = 'avatar-test.txt';
    $this->fs->touch($this->testPath.$invalidFile);

    $request->files = new FileBag([
        'thumbnail' => new UploadedFile(
            $this->testPath.$invalidFile,
            $invalidFile,
            'text/plain',
            null,
            true
        ),
    ]);

    // Act
    $response = $this->fm->handleUpload($request);

    // Assert
    expect($response)->toBeInstanceOf(JsonResponse::class)
        ->and($response->getStatusCode())->toBe(Response::HTTP_BAD_REQUEST)
        ->and(json_decode($response->getContent())->error->message)->toContain(
            "The file for field 'Upload file' was <u>not</u> uploaded. The upload can have a maximum filesize of <b>2 MB</b>.",
        );
    $this->fs->remove($this->testPath.$invalidFile);
});
