<?php
// src/Message/ScoreTransactionMessage.php

namespace App\Message;

class ScoreTransactionMessage
{
    private string $transactionUuid;

    public function __construct(string $transactionUuid)
    {
        $this->transactionUuid = $transactionUuid;
    }

    public function getTransactionUuid(): string
    {
        return $this->transactionUuid;
    }
}