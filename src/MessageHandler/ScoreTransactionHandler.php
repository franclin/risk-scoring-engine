<?php
// src/MessageHandler/ScoreTransactionHandler.php

namespace App\MessageHandler;

use App\Entity\AuditLog;
use App\Entity\Transaction;
use App\Message\ScoreTransactionMessage;
use App\Repository\TransactionRepository;
use App\Service\RiskScoringEngine;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class ScoreTransactionHandler
{
    public function __construct(
        private TransactionRepository $transactionRepository,
        private RiskScoringEngine $riskEngine,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger
    ) {}

    public function __invoke(ScoreTransactionMessage $message): void
    {
        $transaction = $this->transactionRepository->findOneBy(['uuid' => $message->getTransactionUuid()]);
        
        if (!$transaction) {
            $this->logger->error('Transaction not found', ['uuid' => $message->getTransactionUuid()]);
            return;
        }
        
        // Skip if already processed
        if ($transaction->getStatus() !== 'pending') {
            $this->logger->warning('Transaction already processed', ['uuid' => $transaction->getUuid()]);
            return;
        }
        
        $this->logger->info('Processing transaction', ['uuid' => $transaction->getUuid()]);
        
        // Evaluate risk
        $result = $this->riskEngine->evaluate($transaction);
        
        // Update transaction
        $transaction->setRiskScore($result['score']);
        $transaction->setRiskLevel($result['risk_level']);
        $transaction->setStatus($result['decision']);
        $transaction->setRuleResults($result['rule_results']);
        $transaction->setProcessedAt(new \DateTimeImmutable());
        
        // Create audit log
        $auditLog = new AuditLog();
        $auditLog->setTransactionUuid($transaction->getUuid());
        $auditLog->setRiskAction('risk_scoring');
        $auditLog->setPayload($result);
        $auditLog->setStatus('completed');
        $auditLog->setCreatedAt(new \DateTimeImmutable());
        
        $this->entityManager->persist($auditLog);
        $this->entityManager->flush();
        
        $this->logger->info('Transaction processed', [
            'uuid' => $transaction->getUuid(),
            'score' => $result['score'],
            'decision' => $result['decision']
        ]);
    }
}