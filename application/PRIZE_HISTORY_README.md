# Prize History Feature

## Overview
The Prize History feature displays all combination tables created by the logged-in administrator. This feature provides a comprehensive view of generated lottery combinations along with their win records and status.

## Files Created

### 1. Controller: `/application/controllers/admin/Prize.php`
- Handles the Prize History display logic
- Manages pagination and filtering by administrator ID
- Provides AJAX endpoint for dynamic table updates

### 2. Model: `/application/models/Prize_m.php`
- Manages database queries for prize history data
- Calculates win records from combination results
- Handles administrator-specific filtering (ADMINXX pattern)

### 3. View: `/application/views/admin/prize/index.php`
- Complete table display with responsive design
- Pagination controls with configurable page sizes
- Win record columns with dynamic headers
- Active/Expired status indicators

### 4. Styles: `/application/views/admin/prize/prize_history.css`
- Custom styling for the prize history table
- Responsive design for mobile devices
- Color-coded win records and status indicators

## Features

### Table Columns
1. **##** - Row number (01, 02, 03, etc.)
2. **Original** - Original combination table filename
3. **Lotto** - Lottery name (e.g., "Lotto Max")
4. **N** - Number of original picks
5. **R** - Original number of combination tickets
6. **Saved** - Generated filename with ADMINXX format
7. **R (Actual)** - Actual filtered combination tickets
8. **Active** - YES (green) or EXPIRED (red) status
9. **Next Date** - Next draw date for the combination table
10. **Win Record Columns** - Dynamic columns based on lottery type:
    - 7+, 7, 6+, 6, 5+, 5, 4+, 4, 3+, 3 (for 7-pick with bonus ball)

### Key Features
- **Administrator Filtering**: Only shows records for the logged-in administrator
- **Pagination**: Configurable page sizes (10, 20, 50, 100, 200, 300, 500, 1000)
- **Status Indicators**: Color-coded active/expired status
- **Win Records**: Displays actual win counts based on prize profiles
- **Responsive Design**: Works on desktop and mobile devices
- **AJAX Updates**: Dynamic table updates without page refresh

## Database Requirements

The feature expects the following database tables:

### lottery_combination_files
Stores combination file information including filenames, counts, and dates.

### lotteries
Contains lottery configuration including picks and bonus ball settings.

### lottery_prize_profiles
Stores prize information for each lottery type.

### lottery_winning_combinations
Records actual wins for combination files.

See `PRIZE_HISTORY_DATABASE.md` for complete table structures and sample data.

## Navigation Integration

The Prize History is accessible through:
- **Admin Menu**: Predictions → Prize History
- **URL**: `/admin/prize`
- **Breadcrumb**: Dashboard → Prize History

## Usage

1. **Access**: Administrator must be logged into the backend
2. **Filtering**: Automatically filters by logged-in administrator's ID
3. **Pagination**: Use dropdown to change records per page
4. **Sorting**: Default sort by creation date (newest first)
5. **Status**: Active combinations show "YES" (green), expired show "EXPIRED" (red)

## Technical Details

### Administrator Identification
- Files are filtered by pattern: `ADMINXX` where XX is the user ID
- Only records matching the logged-in administrator's ID are displayed

### Status Calculation
- **Active**: Next draw date is today or in the future
- **Expired**: Next draw date has passed

### Win Record Calculation
- Dynamically calculated from `lottery_winning_combinations` table
- Grouped by match count and bonus ball matches
- Supports different lottery configurations (picks + bonus ball)

## Error Handling
- Displays appropriate message if administrator is not logged in
- Shows empty state if no records found
- Handles database connection errors gracefully
- AJAX error handling for dynamic updates

## Performance Considerations
- Pagination limits database load
- Indexed database queries for efficient filtering
- AJAX loading for better user experience
- Responsive design for mobile optimization

## Historic sums on History / At a Glance

Repeating Numbers counts main-number matches between consecutive selected draws.
A range of N draws has N-1 comparisons; percentages use that comparison count.
Extra Draw(s) Included controls which draws are compared. Extra (Bonus) Ball
Included adds one repeat when the current bonus matches the previous bonus;
bonus-to-main and main-to-bonus matches do not count.
Viewing the glance page refreshes any previously saved repeat totals.

Run `https://localhost/lottotrak/admin/migrate` to apply migration
`20261203120000_add_historic_sums_lottery_highlights.php` before opening the updated
glance page. It adds nullable `historic_digit_sum` and `historic_sum` fields to
`lottery_highlights`; existing rows populate when highlights refresh or the glance
page is visited.

If `range_is_all` already exists from an earlier schema update, its migration
skips adding it again and preserves its data. Rerun the migration URL to continue
to the historic-sum fields; do not delete the column or manually advance the
migration version in the database.

The Historic Digit Sums & Sums table is the bottom card in the right column.
It uses the draws in the selected Draw Range, including All Draws when selected.
The glance page's Draw Range menu offers Last 100 whenever more than 100
qualifying draws are available, even when Prediction Start Range is 100. With
100 or fewer qualifying draws, All Draws represents the full available history.
The single-line heading states the actual draw count used. Extra Draw(s) Included
controls whether extra draws (`extra = 0`) participate in the selected range. The
bonus-ball checkbox does not affect these main-ball sums.

The three most frequent digit-sum/winning-sum combinations are ranked by
Occurrences, highest first. A digit sum can appear in more than one place.
Ties use the lower digit sum, then the lower winning sum. Occurrences count
hits for the exact combination; average draws per pair hit is the number of draws used
divided by pair hits. The stored comma-separated `value=count` lists are aligned by
place: `historic_digit_sum` stores the total count for each digit sum (repeated
when it appears in multiple places), and `historic_sum` stores matching-pair
counts, not independent winning-sum totals.

The glance page aggregates fresh counts from the selected draws so
imports, corrections, deletions, and checkbox changes are reflected without
caching an unrelated draw window. Every draw in the selected range
must have calculated sum statistics; missing statistics produce an error rather
than silently using an incomplete profile. Existing historic fields are refreshed
on the next page visit; no additional migration is needed for this change.

## Future Enhancements
- Export functionality (CSV, PDF)
- Advanced filtering options
- Detailed win record drill-down
- Combination file download links
- Real-time status updates
