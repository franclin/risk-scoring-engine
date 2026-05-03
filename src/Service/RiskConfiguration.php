<?php
// src/Service/RiskConfiguration.php

namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class RiskConfiguration
{
    private ParameterBagInterface $params;
    
    public function __construct(ParameterBagInterface $params)
    {
        $this->params = $params;
    }
    
    public function getLowThreshold(): int
    {
        return (int)$this->params->get('risk.low_threshold');
    }
    
    public function getHighThreshold(): int
    {
        return (int)$this->params->get('risk.high_threshold');
    }
    
    public function getVelocityHighThreshold(): int
    {
        return (int)$this->params->get('risk.velocity.high');
    }
    
    public function getVelocityExtremeThreshold(): int
    {
        return (int)$this->params->get('risk.velocity.extreme');
    }
    
    public function getEmailBlacklist(): array
    {
        return $this->params->get('risk.email.blacklist');
    }
    
    public function getMaxAmount(): int
    {
        return (int)$this->params->get('risk.max_amount');
    }
    
    // Generic getter
    public function get(string $key, $default = null)
    {
        if ($this->params->has($key)) {
            return $this->params->get($key);
        }
        return $default;
    }
}