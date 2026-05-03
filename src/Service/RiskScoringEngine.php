<?php
// src/Service/RiskScoringEngine.php

namespace App\Service;

use App\Entity\Transaction;
use App\Rule\RuleInterface;

class RiskScoringEngine
{
    private array $rules = [];
    private RiskConfiguration $config;
    
    public function __construct(iterable $rules, RiskConfiguration $config)
    {
        foreach ($rules as $rule) {
            $this->rules[$rule->getName()] = $rule;
        }
        $this->config = $config;
    }
    
    public function evaluate(Transaction $transaction): array
    {
        $ruleResults = [];
        $totalScore = 0;
        
        foreach ($this->rules as $rule) {
            $result = $rule->evaluate($transaction);
            $ruleResults[] = [
                'rule' => $result->getRuleName(),
                'score' => $result->getScoreContribution(),
                'severity' => $result->getSeverity(),
                'reason' => $result->getReason(),
                'metadata' => $result->getMetadata()
            ];
            
            $weightedScore = $result->getScoreContribution() * ($rule->getWeight() / 100);
            $totalScore += $weightedScore;
        }
        
        $finalScore = min(100, max(0, round($totalScore)));
        
        // Use configuration for thresholds
        $lowThreshold = $this->config->getLowThreshold();
        $highThreshold = $this->config->getHighThreshold();
        
        if ($finalScore < $lowThreshold) {
            $decision = 'approve';
            $riskLevel = 'low';
        } elseif ($finalScore <= $highThreshold) {
            $decision = 'review';
            $riskLevel = 'medium';
        } else {
            $decision = 'reject';
            $riskLevel = 'high';
        }
        
        return [
            'score' => $finalScore,
            'risk_level' => $riskLevel,
            'decision' => $decision,
            'rule_results' => $ruleResults,
            'thresholds_used' => [
                'low' => $lowThreshold,
                'high' => $highThreshold
            ]
        ];
    }
}