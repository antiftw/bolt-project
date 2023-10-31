<?php

use App\Model\ReturnResult;
use App\Tests\UnitTester;

class ReturnResultCest
{
    public function _before(UnitTester $I): void { }

    // tests
    public function test_return_result_model_constructor(UnitTester $I): void
    {
        // Arrange
        $I->wantTo('test the ReturnResult model');

        $message = 'Success';
        $success = true;
        $content = 42;
        $resultSetters = new ReturnResult('irrelevant', false, $content);

        // Act
        $result =  new ReturnResult($message, $success, $content);
        $resultSetters
            ->setMessage($message)
            ->setSuccess($success)
            ->setContent($content);

        // Assert
        $I->assertEquals($message, $result->getMessage());
        $I->assertEquals($success, $result->isSuccess());
        $I->assertEquals($content, $result->getContent());

        $I->assertEquals($message, $resultSetters->getMessage());
        $I->assertEquals($success, $resultSetters->isSuccess());
        $I->assertEquals($content, $resultSetters->getContent());
    }
}
