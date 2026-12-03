-- ============================================================================
-- W5D4 Activity Dashboard - PostgreSQL Queries (NeonDB)
-- Retrieves activities (Call, Meeting, Email) associated with non-deleted
-- Accounts over the last 30 days.
-- ============================================================================

-- Query 1: Breakdown by Account and Activity Type (last 30 days)
SELECT
    a.name AS account_name,
    activity.activity_type,
    COUNT(*) AS activity_count
FROM account a
JOIN (
    SELECT account_id, 'Call' AS activity_type
    FROM call
    WHERE deleted = false
      AND account_id IS NOT NULL
      AND date_start >= NOW() - INTERVAL '30 days'

    UNION ALL

    SELECT account_id, 'Meeting' AS activity_type
    FROM meeting
    WHERE deleted = false
      AND account_id IS NOT NULL
      AND date_start >= NOW() - INTERVAL '30 days'

    UNION ALL

    SELECT account_id, 'Email' AS activity_type
    FROM email
    WHERE deleted = false
      AND account_id IS NOT NULL
      AND COALESCE(date_sent, created_at) >= NOW() - INTERVAL '30 days'
) activity ON activity.account_id = a.id
WHERE a.deleted = false
GROUP BY a.name, activity.activity_type
ORDER BY a.name, activity.activity_type;

-- Query 2: Summary grouped by Activity Type (last 30 days, used by bar chart)
SELECT
    activity.activity_type,
    COUNT(*) AS activity_count
FROM account a
JOIN (
    SELECT account_id, 'Call' AS activity_type
    FROM call
    WHERE deleted = false
      AND account_id IS NOT NULL
      AND date_start >= NOW() - INTERVAL '30 days'

    UNION ALL

    SELECT account_id, 'Meeting' AS activity_type
    FROM meeting
    WHERE deleted = false
      AND account_id IS NOT NULL
      AND date_start >= NOW() - INTERVAL '30 days'

    UNION ALL

    SELECT account_id, 'Email' AS activity_type
    FROM email
    WHERE deleted = false
      AND account_id IS NOT NULL
      AND COALESCE(date_sent, created_at) >= NOW() - INTERVAL '30 days'
) activity ON activity.account_id = a.id
WHERE a.deleted = false
GROUP BY activity.activity_type
ORDER BY activity.activity_type;
