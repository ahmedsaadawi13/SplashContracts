<?php
// FILE: /app/models/Plan.php

/**
 * Plan Model
 * Manages subscription plans
 * Compatible with PHP 7.0+
 */
class Plan extends Model {

    protected $table = 'plans';
    protected $tenantIsolation = false;

    /**
     * Find plan by code
     * @param string $code
     * @return array|null
     */
    public function findByCode($code) {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE code = :code",
            array(':code' => $code)
        );
    }

    /**
     * Get all active plans
     * @return array
     */
    public function getActivePlans() {
        return $this->query(
            "SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY price_monthly ASC"
        );
    }

    /**
     * Get plan features as array
     * @param array $plan
     * @return array
     */
    public static function getFeatures($plan) {
        if (isset($plan['features']) && $plan['features']) {
            $features = json_decode($plan['features'], true);
            return is_array($features) ? $features : array();
        }
        return array();
    }

    /**
     * Check if plan has feature
     * @param array $plan
     * @param string $feature
     * @return bool
     */
    public static function hasFeature($plan, $feature) {
        $features = self::getFeatures($plan);
        return isset($features[$feature]) && $features[$feature];
    }
}
