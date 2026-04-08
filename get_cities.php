<?php
header('Content-Type: application/json');

$countries = [
    'Malaysia' => ['Kuala Lumpur', 'Penang', 'Johor Bahru', 'Selangor', 'Sabah', 'Sarawak', 'Ipoh', 'Malacca'],
    'Singapore' => ['Singapore City', 'Jurong', 'Woodlands', 'Tampines', 'Bedok'],
    'Indonesia' => ['Jakarta', 'Surabaya', 'Bandung', 'Medan', 'Bali'],
    'Thailand' => ['Bangkok', 'Chiang Mai', 'Phuket', 'Pattaya', 'Krabi'],
    'Vietnam' => ['Ho Chi Minh City', 'Hanoi', 'Da Nang', 'Nha Trang'],
    'Philippines' => ['Manila', 'Cebu', 'Davao', 'Quezon City'],
    'United States' => ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Miami'],
    'United Kingdom' => ['London', 'Manchester', 'Birmingham', 'Liverpool'],
    'Australia' => ['Sydney', 'Melbourne', 'Brisbane', 'Perth'],
    'Japan' => ['Tokyo', 'Osaka', 'Kyoto', 'Yokohama'],
    'South Korea' => ['Seoul', 'Busan', 'Incheon', 'Daegu'],
    'China' => ['Beijing', 'Shanghai', 'Guangzhou', 'Shenzhen'],
    'India' => ['Mumbai', 'Delhi', 'Bangalore', 'Chennai']
];

$country = $_GET['country'] ?? '';
$cities = [];

if (isset($countries[$country])) {
    $cities = $countries[$country];
}

echo json_encode(['cities' => $cities]);
?>