<?php
/**
 * Fonctions utilitaires générales
 */

/**
 * Redirige vers une URL
 * @param string $url
 */
if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: " . $url);
        exit;
    }
}

/**
 * Nettoie une entrée utilisateur
 * @param string $data
 * @return string
 */
if (!function_exists('sanitizeInput')) {
    function sanitizeInput($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
}

/**
 * Échappe une chaîne HTML
 * @param string $string
 * @return string
 */
if (!function_exists('escape')) {
    function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Formate une date
 */
if (!function_exists('formatDate')) {
    function formatDate($date, $format = 'd/m/Y') {
        if (empty($date)) {
            return '';
        }
        $dateTime = new DateTime($date);
        return $dateTime->format($format);
    }
}

/**
 * Formate une date et heure
 */
if (!function_exists('formatDateTime')) {
    function formatDateTime($datetime) {
        return formatDate($datetime, 'd/m/Y H:i');
    }
}

/**
 * Temps écoulé depuis une date
 */
if (!function_exists('timeAgo')) {
    function timeAgo($datetime) {
        $timestamp = strtotime($datetime);
        $diff = time() - $timestamp;

        if ($diff < 60) {
            return "À l'instant";
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return "Il y a $mins min" . ($mins > 1 ? 's' : '');
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return "Il y a $hours heure" . ($hours > 1 ? 's' : '');
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return "Il y a $days jour" . ($days > 1 ? 's' : '');
        } else {
            return formatDate($datetime);
        }
    }
}

/**
 * CSRF Token
 */
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verifyCSRFToken')) {
    function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) &&
               hash_equals($_SESSION['csrf_token'], $token);
    }
}

/**
 * Tronque un texte
 */
if (!function_exists('truncate')) {
    function truncate($text, $length = 100, $suffix = '...') {
        if (strlen($text) <= $length) {
            return $text;
        }
        return substr($text, 0, $length) . $suffix;
    }
}

/**
 * Badge de statut
 */
if (!function_exists('getStatusBadgeClass')) {
    function getStatusBadgeClass($status) {
        $classes = [
            STATUS_RECEIVED     => 'bg-blue-100 text-blue-800',
            STATUS_IN_PROGRESS  => 'bg-yellow-100 text-yellow-800',
            STATUS_ACCEPTED     => 'bg-green-100 text-green-800',
            STATUS_REJECTED     => 'bg-red-100 text-red-800',
            OFFER_ACTIVE        => 'bg-green-100 text-green-800',
            OFFER_CLOSED        => 'bg-gray-100 text-gray-800',
            OFFER_DRAFT         => 'bg-yellow-100 text-yellow-800'
        ];

        return $classes[$status] ?? 'bg-gray-100 text-gray-800';
    }
}

/**
 * Label de statut
 */
if (!function_exists('getStatusLabel')) {
    function getStatusLabel($status, $type = 'application') {
        return $type === 'application'
            ? (APPLICATION_STATUSES[$status] ?? $status)
            : (OFFER_STATUSES[$status] ?? $status);
    }
}

/**
 * Date passée ?
 */
if (!function_exists('isPastDate')) {
    function isPastDate($date) {
        return strtotime($date) < time();
    }
}

/**
 * Pagination
 */
if (!function_exists('calculatePagination')) {
    function calculatePagination($totalItems, $currentPage = 1, $itemsPerPage = ITEMS_PER_PAGE) {
        $totalPages = ceil($totalItems / $itemsPerPage);
        $currentPage = max(1, min($currentPage, $totalPages));
        $offset = ($currentPage - 1) * $itemsPerPage;

        return [
            'total_items'   => $totalItems,
            'total_pages'   => $totalPages,
            'current_page'  => $currentPage,
            'items_per_page'=> $itemsPerPage,
            'offset'        => $offset,
            'has_prev'      => $currentPage > 1,
            'has_next'      => $currentPage < $totalPages
        ];
    }
}

/**
 * Nom de fichier upload
 */
if (!function_exists('sanitizeFilename')) {
    function sanitizeFilename($filename) {
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        return uniqid() . '_' . time() . '.' . $extension;
    }
}

/**
 * Taille lisible
 */
if (!function_exists('formatBytes')) {
    function formatBytes($bytes) {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' bytes';
    }
}

/**
 * Debug
 */
if (!function_exists('dd')) {
    function dd($var) {
        echo '<pre>';
        var_dump($var);
        echo '</pre>';
        die();
    }
}
