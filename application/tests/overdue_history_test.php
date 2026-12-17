<?php
define('BASEPATH', __DIR__);
class MY_Model {}
require __DIR__ . '/../models/Statistics_m.php';

class Overdue_history_test_model extends Statistics_m
{
	public $hwc;
	public $db;
	public $cache_cleared = FALSE;
	public function __construct() {}
	public function h_w_c_exists($id) { return $this->hwc; }
	public function clear_hwc_cache($id) { $this->cache_cleared = TRUE; }
}

class Overdue_history_test_db
{
	public $rows;
	public $where = array();
	public $saved;
	private $limit;
	public function __construct($rows) { $this->rows = $rows; }
	public function reset_query() { $this->where = array(); }
	public function where($key, $value) { $this->where[$key] = $value; return $this; }
	public function order_by($key, $direction) { return $this; }
	public function limit($limit) { $this->limit = $limit; return $this; }
	public function get($table)
	{
		$rows = $this->rows;
		if (isset($this->where['extra <>'])) {
			$rows = array_values(array_filter($rows, function($row) { return $row['extra'] != 0; }));
		}
		$this->rows = $rows;
		$this->rows = array_slice(array_reverse($this->rows), 0, $this->limit);
		return $this;
	}
	public function result_array() { return $this->rows; }
	public function update($table, $data) { $this->saved = $data; return TRUE; }
}

function check($condition, $message)
{
	if (!$condition) throw new RuntimeException($message);
}

function reference_counts($draws, $picks, $bonus, $duplicate, $range)
{
	$counts = array_fill(0, $picks + 1, 0);
	for ($i = $range; $i < count($draws); $i++) {
		$hits = 0;
		for ($ball = 1; $ball <= $picks; $ball++) {
			$number = $draws[$i]['ball'.$ball];
			$frequency = 0;
			$last = NULL;
			for ($j = $i - $range; $j < $i; $j++) {
				for ($b = 1; $b <= $picks; $b++) {
					if ($draws[$j]['ball'.$b] == $number) {
						$frequency++;
						$last = $j;
					}
				}
				if ($bonus && $draws[$j]['extra'] == $number && $number != 0) {
					if (!$duplicate) $frequency++;
					$last = $j;
				}
			}
			if ($frequency && $last !== NULL && $i - $last - 1 > round($range / $frequency)) $hits++;
		}
		$counts[$hits]++;
	}
	return $counts;
}

$model = new Overdue_history_test_model();
$draws = array();
foreach (array(
	array(1, 5, 2), array(1, 5, 2), array(2, 3, 4), array(2, 3, 4),
	array(2, 3, 4), array(2, 3, 4), array(1, 5, 2)
) as $numbers) {
	$draws[] = array('ball1' => $numbers[0], 'ball2' => $numbers[1], 'ball3' => $numbers[2], 'extra' => 0);
}
check($model->overdue_draw_counts($draws, 3, FALSE, FALSE, 6) === array(0, 0, 1, 0), 'Two overdue balls should be counted before the tested draw.');
check(array_sum($model->overdue_draw_counts(array_slice($draws, 0, 6), 3, FALSE, FALSE, 6)) === 0, 'A full prior window is required.');

mt_srand(19);
for ($trial = 0; $trial < 100; $trial++) {
	$range = mt_rand(3, 12);
	$draws = array();
	for ($i = 0; $i < $range * 2; $i++) {
		$pool = range(1, 9);
		shuffle($pool);
		$draws[] = array('ball1' => $pool[0], 'ball2' => $pool[1], 'ball3' => $pool[2], 'extra' => mt_rand(0, 9));
	}
	foreach (array(FALSE, TRUE) as $bonus) {
		foreach (array(FALSE, TRUE) as $duplicate) {
			$actual = $model->overdue_draw_counts($draws, 3, $bonus, $duplicate, $range);
			check($actual === reference_counts($draws, 3, $bonus, $duplicate, $range), 'Rolling history differs from the reference calculation.');
			check(array_sum($actual) === $range, 'The tested total must equal the configured range.');
			$short_draws = array_slice($draws, 0, $range + 1);
			check(array_sum($model->overdue_draw_counts($short_draws, 3, $bonus, $duplicate, $range)) === 1,
				'Only draws with a full preceding window should be tested.');
		}
	}
}

$history = array('draw_id' => 10, 'range' => 100, 'extra_included' => 0, 'extra_draws' => 1,
	'picks' => 3, 'duplicate' => 0, 'counts' => array(35, 60, 5, 0));
$model->hwc = array('draw_id' => 10, 'range' => 100, 'extra_included' => 0, 'extra_draws' => 1,
	'overdue_history' => json_encode($history));
$dropdown = $model->overdue_dropdown(1, 3, FALSE, 10);
check($dropdown['options'] === array('ALL' => 'ALL', 1 => '1 (60)', 0 => '0 (35)', 2 => '2 (5)', 3 => '3 (0)'), 'Dropdown must rank frequencies and preserve numeric values.');
check($dropdown['message'] === '', 'Current overdue counts must not show a status message.');
check($model->overdue_dropdown(1, 3, FALSE, 11)['message'] === 'ReCalc required.', 'Stale overdue counts must request ReCalc.');
check(!$model->overdue_history_current($model->hwc, 3, FALSE, 11), 'A new draw must invalidate the history.');
$model->hwc['extra_draws'] = 0;
check(!$model->overdue_history_current($model->hwc, 3, FALSE, 10), 'Changed extra settings must invalidate the history.');
$model->hwc['extra_draws'] = 1;
$model->hwc['range'] = 50;
check(!$model->overdue_history_current($model->hwc, 3, FALSE, 10), 'A changed range must invalidate the history.');

$model->hwc = array('draw_id' => 10, 'range' => 6, 'extra_included' => 0, 'extra_draws' => 0);
$draws = array();
foreach (array(
	array(1, 5, 2), array(1, 5, 2), array(2, 3, 4), array(2, 3, 4),
	array(2, 3, 4), array(2, 3, 4), array(1, 5, 2)
) as $numbers) {
	$draws[] = array('ball1' => $numbers[0], 'ball2' => $numbers[1], 'ball3' => $numbers[2], 'extra' => 7);
}
$draws[] = array('ball1' => 1, 'ball2' => 5, 'ball3' => 2, 'extra' => 0);
$model->db = new Overdue_history_test_db($draws);
$model->save_overdue_history('draws', 1, 3, FALSE);
$saved = json_decode($model->db->saved['overdue_history'], TRUE);
check($saved['counts'] === array(0, 0, 1, 0), 'Saving must exclude extra draws when disabled.');
check($saved['draw_id'] === 10 && $saved['range'] === 6 && $model->cache_cleared, 'Saving must persist context and clear the H-W-C cache.');
echo "Overdue history tests passed.\n";
