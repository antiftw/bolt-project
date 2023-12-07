<?php

use App\Model\ReturnResult;

it('should initialize with default values', function () {
    // Arrange & Act
    $returnResult = new ReturnResult();

    // Assert
    expect($returnResult->getMessage())->toBe('')
        ->and($returnResult->isSuccess())->toBe(true)
        ->and($returnResult->getContent())->toBe(null);
});

it('should initialize with given values', function () {
    // Arrange
    $message = 'Test message';
    $success = false;
    $content = ['key' => 1];

    // Act
    $returnResult = new ReturnResult($message, $success, $content);

    // Assert
    expect($returnResult->getMessage())->toBe($message)
        ->and($returnResult->isSuccess())->toBe($success)
        ->and($returnResult->getContent())->toBe($content);
});

it('should be able to use setters to set values', function () {
    // Arrange
    $message = 'Test message';
    $success = false;
    $content = ['key' => 1];

    // Act
    $returnResult = new ReturnResult();
    $returnResult
        ->setMessage($message)
        ->setSuccess($success)
        ->setContent($content);

    // Assert
    expect($returnResult->getMessage())->toBe($message)
        ->and($returnResult->isSuccess())->toBe($success)
        ->and($returnResult->getContent())->toBe($content);
});
