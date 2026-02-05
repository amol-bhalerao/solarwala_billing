<?php
/**
 * Validation Helper Class
 * Input validation and sanitization
 */

class ValidationHelper
{

    /**
     * Validate email format
     */
    public static function validateEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate phone number
     */
    public static function validatePhone($phone)
    {
        $pattern = '/^[0-9]{10,15}$/';
        return preg_match($pattern, preg_replace('/\D/', '', $phone)) === 1;
    }

    /**
     * Validate GSTIN (Indian GST number)
     */
    public static function validateGSTIN($gstin)
    {
        $pattern = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';
        return preg_match($pattern, strtoupper($gstin)) === 1;
    }

    /**
     * Validate PAN (Permanent Account Number)
     */
    public static function validatePAN($pan)
    {
        $pattern = '/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/';
        return preg_match($pattern, strtoupper($pan)) === 1;
    }

    /**
     * Validate IFSC code
     */
    public static function validateIFSC($ifsc)
    {
        $pattern = '/^[A-Z]{4}0[A-Z0-9]{6}$/';
        return preg_match($pattern, strtoupper($ifsc)) === 1;
    }

    /**
     * Validate HSN code
     * Accepts any combination of digits and letters (flexible format)
     */
    public static function validateHSN($hsn)
    {
        // Allow any alphanumeric code (at least 1 character, max 20)
        return preg_match('/^[a-zA-Z0-9]{1,20}$/', $hsn) === 1;
    }

    /**
     * Validate SAC code
     * Accepts any combination of digits and letters (flexible format)
     */
    public static function validateSAC($sac)
    {
        // Allow any alphanumeric code (at least 1 character, max 20)
        return preg_match('/^[a-zA-Z0-9]{1,20}$/', $sac) === 1;
    }

    /**
     * Validate password strength
     */
    public static function validatePassword($password)
    {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/';
        return preg_match($pattern, $password) === 1;
    }

    /**
     * Sanitize string input
     */
    public static function sanitizeString($string)
    {
        return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate required fields
     */
    public static function validateRequired($data, $required_fields)
    {
        $errors = [];
        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }
        return $errors;
    }

    /**
     * Get input data from request
     */
    public static function getInputData()
    {
        $input = file_get_contents('php://input');
        return json_decode($input, true);
    }
}
?>