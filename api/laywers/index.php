<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once '../../includes/config.php';
require_once '../../includes/functions.php';

// Get query parameters
$specialization = $_GET['specialization'] ?? '';
$practice_type = $_GET['practice_type'] ?? '';
$min_rating = $_GET['min_rating'] ?? '';
$search = $_GET['search'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build filters array
$filters = [
    'specialization' => $specialization,
    'practice_type' => $practice_type,
    'min_rating' => $min_rating,
    'search' => $search,
    'limit' => $limit,
    'offset' => $offset
];

// Get lawyers
$lawyers = getLawyers($filters);

// Get total count
$count_filters = $filters;
unset($count_filters['limit']);
unset($count_filters['offset']);
$total_count = count(getLawyers($count_filters));

// Format response
$response = [
    'success' => true,
    'data' => [
        'lawyers' => array_map(function($lawyer) {
            return [
                'id' => $lawyer['id'],
                'user_id' => $lawyer['user_id'],
                'full_name' => $lawyer['full_name'],
                'specialization' => $lawyer['specialization'],
                'practice_type' => $lawyer['practice_type'],
                'experience_years' => $lawyer['experience_years'],
                'hourly_rate' => (float)$lawyer['hourly_rate'],
                'rating' => (float)$lawyer['rating'],
                'review_count' => (int)$lawyer['review_count'],
                'bio' => $lawyer['bio'],
                'education' => $lawyer['education'],
                'languages' => $lawyer['languages'],
                'avatar' => getAvatarUrl($lawyer['user_id'])
            ];
        }, $lawyers),
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total' => $total_count,
            'total_pages' => ceil($total_count / $limit)
        ]
    ]
];

echo json_encode($response);