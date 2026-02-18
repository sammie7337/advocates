<?php
$lawyer_id = (int)$id;

$lawyer_data = $lawyer->getLawyerById($lawyer_id);

if (!$lawyer_data) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => 'Lawyer not found'
    ]);
    exit();
}

// Get reviews
$review_obj = new Review();
$reviews = $review_obj->getByLawyer($lawyer_id, 10, 0);
$rating_distribution = $review_obj->getRatingDistribution($lawyer_id);

// Get cases count
$case_obj = new Cases();
$cases = $case_obj->getByLawyer($lawyer_id, 100, 0);

// Get availability
$availability = [];
$next_7_days = date('Y-m-d');
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime("+$i days"));
    if (date('N', strtotime($date)) <= 5) { // Monday-Friday only
        $slots = $lawyer->getAvailableSlots($lawyer_id, $date);
        if (!empty($slots)) {
            $availability[] = [
                'date' => $date,
                'slots' => $slots
            ];
        }
    }
}

// Format response
$response = [
    'success' => true,
    'data' => [
        'id' => (int)$lawyer_data['id'],
        'user_id' => (int)$lawyer_data['user_id'],
        'full_name' => $lawyer_data['full_name'],
        'email' => $lawyer_data['email'],
        'phone' => $lawyer_data['phone'],
        'address' => $lawyer_data['address'],
        'specialization' => $lawyer_data['specialization'],
        'specialization_text' => ucfirst($lawyer_data['specialization']) . ' Law',
        'practice_type' => $lawyer_data['practice_type'],
        'practice_type_text' => ucfirst($lawyer_data['practice_type']),
        'experience_years' => (int)$lawyer_data['experience_years'],
        'hourly_rate' => (float)$lawyer_data['hourly_rate'],
        'bio' => $lawyer_data['bio'],
        'education' => $lawyer_data['education'],
        'languages' => $lawyer_data['languages'],
        'rating' => (float)$lawyer_data['rating'],
        'review_count' => (int)$lawyer_data['review_count'],
        'total_cases' => count($cases),
        'is_verified' => (bool)$lawyer_data['is_verified'],
        'verified_at' => $lawyer_data['verified_at'],
        'avatar' => getAvatarUrl($lawyer_data['user_id']),
        'created_at' => $lawyer_data['created_at'],
        'reviews' => array_map(function($r) {
            return [
                'id' => $r['id'],
                'client_name' => $r['client_name'],
                'rating' => (int)$r['rating'],
                'comment' => $r['comment'],
                'case_number' => $r['case_number'],
                'created_at' => $r['created_at'],
                'time_ago' => timeAgo($r['created_at'])
            ];
        }, array_slice($reviews, 0, 5)),
        'rating_distribution' => $rating_distribution,
        'availability' => $availability
    ]
];

echo json_encode($response);