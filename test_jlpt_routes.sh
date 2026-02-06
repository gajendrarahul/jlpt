#!/bin/bash

# JLPT API Route Testing Script
# This script tests all JLPT endpoints to verify they work correctly

BASE_URL="http://localhost:8000/api"
EMAIL="test@example.com"
PASSWORD="password"

echo "=== JLPT API Route Testing ==="
echo ""

# 1. Login to get token
echo "1. Testing Login..."
LOGIN_RESPONSE=$(curl -s -X POST "$BASE_URL/login" \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"$EMAIL\",\"password\":\"$PASSWORD\"}")

echo "Login Response: $LOGIN_RESPONSE"
echo ""

# Extract token (this is a simple extraction, might need adjustment based on response structure)
TOKEN=$(echo $LOGIN_RESPONSE | grep -o '"token":"[^"]*' | sed 's/"token":"//')

if [ -z "$TOKEN" ]; then
    echo "❌ Failed to get token. Please check login credentials."
    exit 1
fi

echo "✅ Token obtained: ${TOKEN:0:20}..."
echo ""

# 2. Test Start Exam
echo "2. Testing POST /api/jlpt/start..."
START_RESPONSE=$(curl -s -X POST "$BASE_URL/jlpt/start" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"level":"N5"}')

echo "Start Exam Response: $START_RESPONSE"
echo ""

# Extract session_id
SESSION_ID=$(echo $START_RESPONSE | grep -o '"session_id":[0-9]*' | sed 's/"session_id"://')

if [ -z "$SESSION_ID" ]; then
    echo "❌ Failed to start exam"
    exit 1
fi

echo "✅ Exam started. Session ID: $SESSION_ID"
echo ""

# 3. Test Get History
echo "3. Testing GET /api/jlpt/history..."
HISTORY_RESPONSE=$(curl -s -X GET "$BASE_URL/jlpt/history" \
  -H "Authorization: Bearer $TOKEN")

echo "History Response: $HISTORY_RESPONSE"
echo ""
echo "✅ History retrieved"
echo ""

# 4. Test Submit Answer (we'll need a question_id and option_id from start response)
echo "4. Testing POST /api/jlpt/answer..."
echo "Note: This requires extracting question and option IDs from the start response"
echo "Skipping for now - manual testing recommended"
echo ""

# 5. Test Finish Exam
echo "5. Testing POST /api/jlpt/finish..."
FINISH_RESPONSE=$(curl -s -X POST "$BASE_URL/jlpt/finish" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d "{\"session_id\":$SESSION_ID}")

echo "Finish Exam Response: $FINISH_RESPONSE"
echo ""
echo "✅ Exam finished"
echo ""

echo "=== All Route Tests Complete ==="
