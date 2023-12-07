<?php

namespace App\Service\Core;

use Bolt\Common\Str;
use Bolt\Configuration\Config;
use Bolt\Factory\MediaFactory;
use Bolt\Twig\TextExtension;
use Cocur\Slugify\Slugify;
use Doctrine\ORM\EntityManagerInterface;
use Sirius\Upload\Handler;
use Sirius\Upload\Result\Collection;
use Sirius\Upload\Result\ResultInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\FileBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Throwable;

class FileManager
{
    private Request $request;

    public function __construct(
        private MediaFactory $mediaFactory,
        private EntityManagerInterface $em,
        private Config $config,
        private TextExtension $textExtension,
        private Filesystem $filesystem,
        private TagAwareCacheInterface $cache
    ) {
    }
    // Not used at the moment, since we're only allowing uploads from the local filesystem.
    //    public function handleURLUpload(Request $request): Response
    //    {
    //        $url = $request->get('url', '');
    //        $filename = basename($url);
    //
    //        $locationName = $request->get('location', '');
    //        $path = $request->get('path') . $filename;
    //        $folderpath = $this->config->getPath($locationName, true, 'tmp/');
    //        $target = $this->config->getPath($locationName, true, 'tmp/' . $path);
    //
    //        try {
    //            // Make sure temporary folder exists
    //            $this->filesystem->mkdir($folderpath);
    //            // Create temporary file
    //            $this->filesystem->copy($url, $target);
    //        } catch (Throwable $e) {
    //            return new JsonResponse([
    //                'error' => [
    //                    'message' => $e->getMessage(),
    //                ],
    //            ], Response::HTTP_BAD_REQUEST);
    //        }
    //
    //        $file = new UploadedFile($target, $filename);
    //        $bag = new FileBag();
    //        $bag->add([$file]);
    //        $request->files = $bag;
    //
    //        $response = $this->handleUpload($request);
    //
    //        // The file is automatically deleted. It may be that we don't need this.
    //        $this->filesystem->remove($target);
    //
    //        return $response;
    //    }

    public function handleUpload(Request $request): JsonResponse
    {
        $locationName = $request->get('location', '');
        $path = $request->get('path', '');

        $basepath = $this->config->getPath($locationName);
        $target = $this->config->getPath($locationName, true, $path);

        // Make sure we don't move it out of the root.
        if (Str::startsWith(path::makeRelative($target, $basepath), '../')) {
            return new JsonResponse([
                'error' => [
                    'message' => 'You are not allowed to do that.',
                ],
            ], Response::HTTP_BAD_REQUEST);
        }

        $uploadHandler = new Handler($target, [
            Handler::OPTION_AUTOCONFIRM => true,
            Handler::OPTION_OVERWRITE => false,
        ]);

        $acceptedFileTypes = array_merge($this->config->getMediaTypes()->toArray(), $this->config->getFileTypes()->toArray());
        $maxSize = $this->config->getMaxUpload();

        $uploadHandler->addRule(
            'extension',
            ['allowed' => $acceptedFileTypes],
            'The file for field \'{label}\' was <u>not</u> uploaded. It should be a valid file type. Allowed are <code>'.implode('</code>, <code>', $acceptedFileTypes).'.',
            'Upload file'
        );

        $uploadHandler->addRule(
            'size',
            ['size' => $maxSize],
            'The file for field \'{label}\' was <u>not</u> uploaded. The upload can have a maximum filesize of <b>'.$this->textExtension->formatBytes($maxSize).'</b>.',
            'Upload file'
        );

        $uploadHandler->addRule(
            'callback',
            ['callback' => [$this, 'checkJavascriptInSVG']],
            'It is not allowed to upload SVG\'s with embedded Javascript.',
            'Upload file'
        );

        $uploadHandler->setSanitizerCallback(function ($name) {
            return $this->sanitiseFilename($name);
        });

        // Clear the 'files_index' cache.
        $this->cache->invalidateTags(['fileslisting']);

        try {
            /** @var UploadedFile|File|ResultInterface|Collection $result */
            $result = $uploadHandler->process($request->files->all());
        } catch (\Throwable $e) {
            return new JsonResponse([
                'error' => [
                    'message' => $e->getMessage().' Ensure the upload does <em><u>not</u></em> exceed the maximum filesize of <b>'.$this->textExtension->formatBytes($maxSize).'</b>, and that the destination folder (on the webserver) is writable.',
                ],
            ], Response::HTTP_BAD_REQUEST);
        }

        if ($result->isValid()) {
            try {
                $media = $this->mediaFactory->createFromFilename($locationName, $path, $result->__get('name'));
                if ($this->mediaFactory->isImage($media)) {
                    $this->em->persist($media);
                    $this->em->flush();
                }

                return new JsonResponse($media->getFilenamePath());
            } catch (\Throwable $e) {
                // something wrong happened, we don't need the uploaded files anymore
                $result->clear();

                throw $e;
            }
        }

        // image was not moved to the container, where are error messages
        $messages = $result->getMessages();

        return new JsonResponse([
            'error' => [
                'message' => implode(', ', $messages),
            ],
        ], Response::HTTP_BAD_REQUEST);
    }

    private function sanitiseFilename(string $filename): string
    {
        $extensionSlug = new Slugify(['regexp' => '/([^a-z0-9]|-)+/']);
        $filenameSlug = new Slugify(['lowercase' => false]);

        $extension = $extensionSlug->slugify(Path::getExtension($filename));
        $filename = $filenameSlug->slugify(Path::getFilenameWithoutExtension($filename));

        return $filename.'.'.$extension;
    }
}
