<?php
error_reporting(E_ALL & ~E_DEPRECATED);
define('BASEPATH', __DIR__);

class MY_Model {}
function log_message($level, $message) {}
require_once __DIR__ . '/../models/Statistics_m.php';

class SnapshotRows {
	public $rows;
	private $index;
	public function __construct($rows) { $this->rows = $rows; }
	public function first_row($type) { $this->index = 0; return $this->rows[0] ?? null; }
	public function next_row($type) { return $this->rows[++$this->index] ?? null; }
	public function free_result() {}
}
class SnapshotDb {
	public $updates = array();
	public $queries = array();
	public $succeed = true;
	public function where($key, $value) { return $this; }
	public function update($table, $data) { $this->updates[] = $data; return $this->succeed; }
	public function query($sql) {
		$this->queries[] = $sql;
		$rows = array();
		for ($i = 0; $i < 6; $i++) {
			$rows[] = array('ball1' => $i % 2 ? 2 : 1, 'extra' => 6, 'draw_date' => '2026-01-01');
		}
		return new SnapshotRows($rows);
	}
}
class SnapshotLotteries {
	public $lottery;
	public $previous;
	public function get($id) { return $this->lottery; }
	public function lotto_table_convert($name) { return 'draws'; }
	public function lotto_table_exists($name) { return true; }
	public function get_previous_draw($name, $id) { return $this->previous; }
}
class SnapshotLoader {
	public function model($name) {}
}
class SnapshotCache {
	public $deleted = array();
	public function delete($key) { $this->deleted[] = $key; }
}
function check_snapshot($condition, $message) {
	if (!$condition) {
		fwrite(STDERR, $message . PHP_EOL);
		exit(1);
	}
}

$model = (new ReflectionClass('Statistics_m'))->newInstanceWithoutConstructor();
$model->db = new SnapshotDb();
$model->load = new SnapshotLoader();
$model->cache = new SnapshotCache();
$model->lotteries_m = new SnapshotLotteries();
$model->lotteries_m->lottery = (object) array('lottery_name' => 'Example', 'balls_drawn' => 1, 'duplicate_extra_ball' => 0);
$model->lotteries_m->previous = (object) array('id' => 11, 'ball1' => 1, 'extra' => 7, 'draw_date' => '2026-01-02');
$current = array('draw_id' => 12, 'range' => 7, 'extra_included' => 1, 'extra_draws' => 0);

check_snapshot($model->populate_previous_followers_from_draw(14, $current), 'Standard recovery failed');
$snapshot = $model->db->updates[0];
check_snapshot($snapshot['prev_draw_id'] === 11, 'Wrong previous draw');
check_snapshot(strpos($snapshot['prev_lottery_followers'], '1>2=3') !== false, 'Standard follower data missing');
check_snapshot(strpos($model->db->queries[0], "draw_date <= '2026-01-02'") !== false, 'Previous draw cutoff missing');

$model->lotteries_m->lottery->duplicate_extra_ball = 1;
check_snapshot($model->populate_previous_followers_from_draw(15, $current), 'Independent extra recovery failed');
check_snapshot(strpos($model->db->updates[1]['prev_lottery_followers'], '1>2=3#6=3') !== false, 'Independent extra follower data missing');

$model->lotteries_m->previous = null;
check_snapshot(!$model->populate_previous_followers_from_draw(15, $current), 'Missing previous draw must fail');
check_snapshot(count($model->db->updates) === 2, 'Missing draw unexpectedly saved data');

echo "Follower snapshot tests passed\n";
