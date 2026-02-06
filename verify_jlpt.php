<?php

require __DIR__ . '/vendor/autoload.php';

$client = new GuzzleHttp\Client(['base_uri' => 'http://127.0.0.1:8000/api/']);
$email = 'test@example.com';
$password = 'password';

// 1. Login
echo "Logging in...\n";
try {
    $response = $client->post('login', [
        'form_params' => [
            'email' => $email,
            'password' => $password,
        ]
    ]);
    $data = json_decode($response->getBody(), true);
    $token = $data['authorisation']['token'] ?? $data['access_token'] ?? null;

    if (!$token) {
        // Try identifying token structure from AuthController
        $token = $data['token'] ?? null;
    }

    // Check AuthController.php. It seems to use 'authorisation' -> 'token' or similar.
    // Based on previous conversations, I'll assume standard JWT structure or adapt.
    // Let's print data to be sure if it fails.
    if (!$token) {
         echo "Login failed. Response: " . $response->getBody() . "\n";
         exit(1);
    }
    echo "Login successful. Token acquired.\n";

    // 2. Start Exam 1
    echo "Starting Exam 1 (N5)...\n";
    $response = $client->post('jlpt/start', [
        'headers' => ['Authorization' => 'Bearer ' . $token],
        'form_params' => ['level' => 'N5']
    ]);
    $exam1 = json_decode($response->getBody(), true);
    $sessionId1 = $exam1['session_id'];
    $questions1 = $exam1['questions'];

    $q1Ids = [];
    foreach ($questions1 as $section => $qs) {
        foreach ($qs as $q) {
            $q1Ids[] = $q['id'];
        }
    }
    echo "Exam 1 started. Session ID: $sessionId1. Questions count: " . count($q1Ids) . "\n";

    // 3. Submit Answers for Exam 1 (to mark them as used)
    echo "Submitting answers for Exam 1...\n";
    foreach ($questions1 as $section => $qs) {
        foreach ($qs as $q) {
            // Pick first option
            $optionId = $q['options'][0]['id'];
            $client->post('jlpt/answer', [
                'headers' => ['Authorization' => 'Bearer ' . $token],
                'form_params' => [
                    'session_id' => $sessionId1,
                    'question_id' => $q['id'],
                    'option_id' => $optionId
                ]
            ]);
        }
    }

    // Finish Exam 1
    $client->post('jlpt/finish', [
        'headers' => ['Authorization' => 'Bearer ' . $token],
        'form_params' => ['session_id' => $sessionId1]
    ]);
    echo "Exam 1 finished.\n";

    // 4. Start Exam 2 (N5) - Should be different questions
    echo "Starting Exam 2 (N5)...\n";
    $response = $client->post('jlpt/start', [
        'headers' => ['Authorization' => 'Bearer ' . $token],
        'form_params' => ['level' => 'N5']
    ]);
    $exam2 = json_decode($response->getBody(), true);
    $questions2 = $exam2['questions'];

    $q2Ids = [];
    foreach ($questions2 as $section => $qs) {
        foreach ($qs as $q) {
            $q2Ids[] = $q['id'];
        }
    }
    echo "Exam 2 started. Questions count: " . count($q2Ids) . "\n";

    // Check intersection
    $intersection = array_intersect($q1Ids, $q2Ids);
    if (count($intersection) > 0) {
        echo "FAILURE: Found repeated questions: " . implode(',', $intersection) . "\n";
    } else {
        echo "SUCCESS: No repeated questions found.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    if ($e instanceof GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
        echo "Response: " . $e->getResponse()->getBody() . "\n";
    }
}
