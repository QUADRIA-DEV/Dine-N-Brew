
#!/bin/bash
set -euo pipefail

REPO="QUADRIA-DEV/Dine-N-Brew"
MILESTONE="December 2026 - Booking Page & Information"

echo "Checking repository..."
gh repo view "$REPO" >/dev/null

echo "Checking milestone..."

MILESTONE_NUMBER=$(gh api "repos/$REPO/milestones?state=all&per_page=100" \
  --jq ".[] | select(.title == \"$MILESTONE\") | .number" | head -n 1 || true)

if [ -z "$MILESTONE_NUMBER" ]; then
  MILESTONE_NUMBER=$(gh api -X POST "repos/$REPO/milestones" \
    -f title="$MILESTONE" \
    -f description="December priority: Dine N' Brew Booking Page frontend development." \
    -f due_on="2026-12-31T23:59:59Z" \
    --jq '.number')
fi

echo "Milestone #$MILESTONE_NUMBER ready."

create_issue() {
  TITLE="$1"
  BODY="$2"

  EXISTING=$(gh issue list \
    --repo "$REPO" \
    --state all \
    --limit 100 \
    --json number,title \
    --jq ".[] | select(.title == \"$TITLE\") | .number" | head -n 1 || true)

  if [ -n "$EXISTING" ]; then
    echo "Existing issue: #$EXISTING"
    echo "$EXISTING"
  else
    NUMBER=$(gh api -X POST "repos/$REPO/issues" \
      -f title="$TITLE" \
      -f body="$BODY" \
      -F milestone="$MILESTONE_NUMBER" \
      --jq '.number')

    echo "Created issue: #$NUMBER"
    echo "$NUMBER"
  fi
}

PARENT_BODY=$(cat <<'EOF'
## Overview
Develop the frontend Booking Page & Information module for Dine N' Brew.

**Priority:** December 2026
**Role:** Frontend Developer

## Sub-issues
- [ ] Booking Page Layout & Responsive Design
- [ ] Booking Information Form
- [ ] Interactive Booking Calendar
- [ ] Booking Form Validation & Feedback
- [ ] Booking API Integration

## Definition of Done
- [ ] Booking page implemented.
- [ ] Form and calendar functional.
- [ ] Responsive across desktop and mobile.
- [ ] Validation and feedback implemented.
- [ ] Backend integration completed.
- [ ] Tested and ready for review.
EOF
)

PARENT=$(create_issue "FE: Booking Page & Information" "$PARENT_BODY" | tail -n 1)

create_subissue() {
  TITLE="$1"
  BODY="$2"

  NUMBER=$(create_issue "$TITLE" "$BODY

---
Parent Issue: #$PARENT" | tail -n 1)

  echo "- [ ] #$NUMBER — $TITLE" >> "$TASK_FILE"
}

TASK_FILE=$(mktemp)
trap 'rm -f "$TASK_FILE"' EXIT

create_subissue "FE: Booking Page Layout & Responsive Design" "$(cat <<'EOF'
## Tasks
- [ ] Create Booking Page layout.
- [ ] Apply Dine N' Brew branding.
- [ ] Add page heading and booking instructions.
- [ ] Organize form fields into sections.
- [ ] Add appropriate labels and instructions.
- [ ] Add Submit Booking button.
- [ ] Implement responsive desktop and mobile layouts.
EOF
)"

create_subissue "FE: Booking Information Form" "$(cat <<'EOF'
## Tasks
- [ ] Customer name.
- [ ] Customer contact information.
- [ ] Preferred booking date.
- [ ] Preferred booking time.
- [ ] Number of guests.
- [ ] Booking type or purpose.
- [ ] Special requests.
- [ ] Required and optional field indicators.
- [ ] Appropriate placeholders and input types.
- [ ] Prevent incomplete submissions.
EOF
)"

create_subissue "FE: Interactive Booking Calendar" "$(cat <<'EOF'
## Tasks
- [ ] Implement interactive calendar.
- [ ] Add month navigation.
- [ ] Enable date selection.
- [ ] Display selected date.
- [ ] Prevent invalid date selections.
- [ ] Synchronize calendar with booking form.
- [ ] Ensure mobile responsiveness.
- [ ] Coordinate availability rules with backend/admin.

**Note:** Final availability rules require administrator confirmation.
EOF
)"

create_subissue "FE: Booking Form Validation & Feedback" "$(cat <<'EOF'
## Tasks
- [ ] Required field validation.
- [ ] Success and error messages.
- [ ] Loading indicator.
- [ ] Prevent duplicate submissions.
- [ ] Preserve information after recoverable errors.
- [ ] Explain administrator confirmation.
- [ ] Display initial booking status as Pending.
EOF
)"

create_subissue "FE: Booking API Integration" "$(cat <<'EOF'
## Tasks
- [ ] Coordinate with backend developer.
- [ ] Connect booking form to API.
- [ ] Submit booking information.
- [ ] Handle API responses and errors.
- [ ] Integrate availability restrictions.
- [ ] Verify Pending status.
- [ ] Test successful and failed submissions.

**Dependency:** Backend API availability and confirmed booking rules.
EOF
)"

echo "Updating parent issue checklist..."

FINAL_BODY="$PARENT_BODY

## Linked Issues

$(cat "$TASK_FILE")"

gh issue edit "$PARENT" --repo "$REPO" --body "$FINAL_BODY"

echo ""
echo "=================================="
echo "ALL BOOKING ISSUES CREATED!"
echo "=================================="
echo "Milestone: $MILESTONE"
echo "Parent: https://github.com/$REPO/issues/$PARENT"
echo "Sub-issues: 5"

