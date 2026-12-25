<style>
	.card {
		background-color: #ffffff;
		border: 1px solid rgba(0, 34, 51, 0.1);
		box-shadow: 2px 4px 10px 0 rgba(0, 34, 51, 0.05), 2px 4px 10px 0 rgba(0, 34, 51, 0.05);
		border-radius: 0.15rem;
	}

	/* Tabs Card */
	.tab-card {
		border: 1px solid #eee;
	}

	.glance-top {
		height: auto;
	}

	.glance-bottom {
		height: auto;
	}
	.glance-col {
		display: flex;
		flex-direction: column;
	}
	.glance-col .glance-bottom {
		flex: 1 1 auto;
	}

	.tab-card-header {
		background: none;
	}

	/* Default mode */
	.tab-card-header>.nav-tabs {
		border: none;
		margin: 0px;
	}

	.tab-card-header>.nav-tabs>li {
		margin-right: 2px;
	}

	.tab-card-header>.nav-tabs>li>a {
		border: 0;
		border-bottom: 2px solid transparent;
		margin-right: 0;
		color: #737373;
		padding: 2px 15px;
	}

	.tab-card-header>.nav-tabs>li>a.show {
		border-bottom: 2px solid #007bff;
		color: #007bff;
	}

	.tab-card-header>.nav-tabs>li>a:hover {
		color: #007bff;
	}

	.tab-card-header>.tab-content {
		padding-bottom: 0;
	}

	.card-title {
		color: #000000;
	}

	.card-text {
		color: steelblue;
	}

	table {
		border: 1px solid black;
		display: inline-block;
		max-width: 178px;
		margin: 20px;
	}
	table.historic-sums-table {
		display: table;
		max-width: none;
		width: 100%;
		margin: 0;
	}
	.historic-sums-header {
		overflow-x: auto;
	}
	.card-title.historic-sums-title {
		float: none;
		font-size: 1rem;
		white-space: nowrap;
	}
</style>
<h2><?php echo 'AT A GLANCE Highlights for the ' . $lottery->lottery_name . ' Lottery'; ?></h2>
<?php $max = $lottery->balls_drawn;
$b = 1;
?>
<h5 style="text-align:left"><?php echo anchor('admin/history', 'Back to Lottery Win History Dashboard', 'title="Back to Lottery Win History"'); ?></h5>
<section>
	<div class="container">
		<div class="row">
			<div class="col-12">
				<div class="card mt-3 tab-card">
					<div id="error"></div>
					<div class="card-header tab-card-header">
						<div class="d-flex flex-row-reverse">
							<div class="p-1">
								<div class="dropdown" style="margin-left: 50px;">
									<button class="btn btn-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
										Draw Range
									</button>
									<div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
										<?php foreach ($lottery->last_drawn['options'] as $step) : ?>
											<a class="dropdown-item <?php if ($step == $lottery->last_drawn['range']) echo 'active'; ?>" href="<?= base_url('admin/history/glance/' . $lottery->id . '/' . $step); ?>">Last <?= $step; ?></a>
										<?php endforeach; ?>
										<a class="dropdown-item <?php if ($lottery->last_drawn['range'] >= $lottery->last_drawn['all']) echo 'active'; ?>" href="<?= base_url('admin/history/glance/' . $lottery->id . '/' . $lottery->last_drawn['all']); ?>">All Draws (<?= $lottery->last_drawn['all']; ?>)</a>
									</div>
								</div>
							</div>
							<div class="p-2">
								<div class="form-check">
									<?php // Removed $js = "location.href='".base_url()."admin/history/glance/".$lottery->id."/".(!$interval ? $sel_range : ($sel_range*100))."/extra'";
							$js = "location.href='" . base_url() . "admin/history/glance/" . $lottery->id . "/extra'";
									$attr = array(
										'onClick' 	=> "$js",
										'class'		=> "form-check-input",
										'id'		=>	"extra_included"
									);
									$extra = array('for' => 'extra_lb');
									echo form_checkbox('extra_included', set_value('extra_included', '1'), set_checkbox('extra_included', '1', (!empty($lottery->extra_included))), $attr);
									echo form_label('Extra (Bonus) Ball Included?', 'extra_lb', $extra);
									?>
								</div>
							</div>
							<div class="p-3">
								<div class="form-check" style="margin-top:-8px;">
									<?php // Removed $js = "location.href='".base_url()."admin/history/glance/".$lottery->id."/".(!$interval ? $sel_range : ($sel_range*100))."/draws'";
							$js = "location.href='" . base_url() . "admin/history/glance/" . $lottery->id . "/draws'";
									$attr = array(
										'onClick' 	=> "$js",
										'class'		=> "form-check-input",
										'id'		=>	"extra_draws"
									);
									$extra = array('for' => 'extra_draw_lb');
									echo form_checkbox('extra_draws', '1', set_checkbox('extra_draws', '1', (!empty($lottery->extra_draws))), $attr);
									echo form_label('Extra Draw(s) Included?', 'extra_draw_lb', $extra);
									?>
								</div>
							</div>
							<div class="p-2" style="margin-right: auto;">
								<span style="font-size: 1.1em;">Draw Range: <?= $lottery->last_drawn['actual_count']; ?> Draws</span>
							</div>
						</div>
					</div>
					<?php if (!empty($message)): ?>
						<div class="container-fluid">
							<div class="row">
								<div class="col-12">
									<div class="alert alert-success" role="alert" style="margin-bottom: 20px;">
										<i class="fas fa-check-circle"></i> <?= $message; ?>
									</div>
								</div>
							</div>
						</div>
					<?php endif; ?>
					<div class="content">
						<div class="container-fluid">
						<div class="row align-items-stretch">
							<div class="col-lg-6 mt-4 glance-col">
									<div class="card glance-top">
										<div class="card-header border-0">
											<div class="d-flex justify-content-between">
												<h3 class="card-title">Current Lottery Trends</h3>
											</div>
										</div>
										<div class="card-body">
											<div class="d-flex">
												<h5 class="d-flex flex-column ">

													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<p class="text-success text-xl">
															<i class="ion ion-ios-refresh-empty"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">UP / DOWN TRENDS</span>
														</p>
													</div>
													<!-- /.d-flex -->
													<span>This is the current number of UP / DOWN Trends:</span>
													<?php $trends = $lottery->last_drawn['trends']; // Iterate into an array
													$trend_arr = explode(",", $trends);
													echo "<br /><br />";
													foreach ($trend_arr as $c => $t) :
														if (substr($t, 0, 3) == 'up=') echo "<span style='display: inline'>UP Trends: <strong>" . (int) filter_var($t, FILTER_SANITIZE_NUMBER_INT) . "</strong></span><br />";
														if (substr($t, 0, 5) == 'down=') echo "<span style='display: inline'> DOWN Trends: <strong>" . (int) filter_var($t, FILTER_SANITIZE_NUMBER_INT) . "</strong></span><br />";
														if (strtotime($t)) echo "<span style='display: inline'> Last Occurrence: <strong>" . date("l, F j, Y", strtotime(str_replace('/', '-', $t))) . "</strong><br />";
													endforeach;
													if ($trend_arr[3] == 'up') echo "<span style='display: inline'><strong>Last Trend</strong> was: <strong>UP TREND.</strong><br />";
													if ($trend_arr[3] == 'down') echo "<span style='display: inline'><strong>Last Trend</strong> was: <strong>DOWN TREND.</strong></br>";
													if ($trend_arr[5] == 'up') echo "<br /><br />The current Trend over this range is: <strong>UP</strong><br />The number of <strong>UP</strong> trends are: <strong>" . $trend_arr[4] . "</strong>";
													if ($trend_arr[5] == 'down') echo "<br /><br />The current Trend over this range is: <strong>DOWN</strong><br /> The number of <strong>DOWN</strong> trends are: <strong>" . $trend_arr[4] . "</strong>";
													?>
												</h5>
											</div>
											<!-- /.d-flex -->
										</div>
									</div>
									<!-- /.card -->
									<div class="card mt-4 mb-4 glance-bottom">
										<div class="card-header border-0">
											<div class="d-flex justify-content-between">
												<h3 class="card-title">Sum of Winning Numbers & Digits</h3>
											</div>
										</div>
										<div class="card-body">
											<div class="d-flex">
												<h5 class="d-flex flex-column">

													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<p class="text-success text-xl">
															<i class="ion ion-ios-refresh-empty"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">TOTAL SUMS</span>
														</p>
													</div>
													<!-- /.d-flex -->
													<?php $sums_history = $lottery->last_drawn['sums_history']; // Total Sums
													$sums_string = explode("|", $sums_history);
													$sums_counts = explode(",", $sums_string[0]); // These are number of sums with the occurrences. e.g. 152=3, .
													$sums_range = explode(",", $sums_string[1]); // These are the top numbers that are known to repeat during a given range
													$percents = array(5 => "1 to 5", 10 => '6 to 10', 15 => '11 to 15', 20 => '16 to 20', 25 => '21 to 25', 30 => '26 to 30', 35 => '31 to 35', 40 => '36 to 40', 45 => '41 to 45', 50 => '46 to 50');
													$s = '';
													foreach ($sums_counts as $c => $t) :
														$sums = explode('=', $t);
														if (($sums[0] != '0') && ($sums[1] != '0')) $s .= 'Sum: <strong>' . $sums[0] . '</strong> has occurred <strong>' . $sums[1] . "</strong> times.<br />";
													endforeach;
													$s = (!empty($s) ? substr($s, 0, -2) . '.' : 'There are no sums for this lottery.<br />');
													echo "<span style='display: inline'>" . $s . "</span>";
													$s = '';
													$top = explode('=', $sums_range[0]);
													foreach ($percents as $k => $v) :
														if (intval($top[0]) == intval($k)) :
															$s = "The total sum had an <strong>" . $sums_range[1] . "</strong> of <strong>" . $v . "</strong>% from the previous draw and has occurred <strong>" . $top[1] . "</strong> times.<br />";
															break;
														endif;
													endforeach;
													echo "<br />";
													echo "<span style='display: inline'>" . $s . "</span><br />"; ?>
													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<p class="text-success text-xl">
															<i class="ion ion-ios-refresh-empty"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">DIGIT SUMS</span>
														</p>
													</div>
													<!-- /.d-flex -->
													<?php $digits_history = $lottery->last_drawn['digits_history']; // Digit Sums
													$digits_string = explode("|", $digits_history);
													$digits_counts = explode(",", $digits_string[0]); // These are number of sums with the occurrences. e.g. 152=3, .
													$digits_range = explode(",", $digits_string[1]); // These are the top numbers that are known to repeat during a given range
													$percents = array(5 => "1 to 5", 10 => '6 to 10', 15 => '11 to 15', 20 => '16 to 20', 25 => '21 to 25', 30 => '26 to 30', 35 => '31 to 35', 40 => '36 to 40', 45 => '41 to 45', 50 => '46 to 50');
													$s = '';
													foreach ($digits_counts as $c => $t) :
														$digits = explode('=', $t);
														if (($digits[0] != '0') && ($digits[1] != '0')) $s .= 'Digit Sum: <strong>' . $digits[0] . '</strong> has occurred <strong>' . $digits[1] . "</strong> times.<br />";
													endforeach;
													$s = (!empty($s) ? substr($s, 0, -2) . '.' : 'There are no digit sums for this lottery.<br />');
													echo "<br />";
													echo "<span style='display: inline'>" . $s . "</span>";
													$s = '';
													$top = explode('=', $digits_range[0]);
													foreach ($percents as $k => $v) :
														if (intval($top[0]) == intval($k)):
															$s = "<p>The digit sums had an <strong>" . $digits_range[1] . "</strong> of <strong>" . $v . "</strong>% from the previous draw and has occurred <strong>" . $top[1] . "</strong> times.</p>";
															break;
														endif;
													endforeach;
													echo "<br />";
													echo "<span style='display: inline'>" . $s . "</span><br />";
													?>
													<div class="d-flex justify-content-between align-items-center border-bottom mb-3 mt-3">
														<p class="text-warning text-xl">
															<i class="ion ion-ios-stats"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">DIGIT SUM PREDICTION</span>
														</p>
													</div>
													<!-- /.d-flex -->
													<?php
													$runners_up  = isset($lottery->last_drawn['predicted_runners_up']) ? $lottery->last_drawn['predicted_runners_up'] : '';
													$all_entries = (!empty($runners_up)) ? explode(',', $runners_up) : array();
													$places      = array('1st', '2nd', '3rd');
													$place_badges = array(
														'1st' => 'badge badge-warning',
														'2nd' => 'badge badge-secondary',
														'3rd' => 'badge badge-light border'
													);
													// Detect new format (5 parts per entry: ds=ws=combined=freq=overdue)
													$has_scores = (!empty($all_entries) && count(explode('=', $all_entries[0])) === 5);
													if ($has_scores) :
													?>
													<div class="table-responsive">
														<table class="table table-sm table-bordered mb-2" style="font-size:0.88rem;">
															<thead class="thead-light">
																<tr>
																	<th class="text-center" style="white-space:nowrap;">Place</th>
																	<th class="text-center" style="white-space:nowrap;">Digit Sum</th>
																	<th class="text-center" style="white-space:nowrap;">Winning Sum</th>
																	<th class="text-center" style="white-space:nowrap;">Frequency</th>
																	<th class="text-center" style="white-space:nowrap;">Overdue</th>
																	<th class="text-center" style="white-space:nowrap;">Overall</th>
																</tr>
															</thead>
															<tbody>
																<?php foreach ($all_entries as $idx => $entry) :
																	$p = explode('=', $entry);
																	if (count($p) === 5 && intval($p[0]) > 0) :
																		$place      = isset($places[$idx]) ? $places[$idx] : '';
																		$badge_cls  = isset($place_badges[$place]) ? $place_badges[$place] : 'badge badge-secondary';
																		$overdue_v  = floatval($p[4]);
																		$overdue_cl = ($overdue_v >= 2.0) ? 'text-danger font-weight-bold' : (($overdue_v >= 1.0) ? 'text-warning font-weight-bold' : 'text-muted');
																		$row_cls    = ($idx === 0) ? 'table-warning' : '';
																?>
																<tr class="<?= $row_cls ?>">
																	<td class="text-center"><span class="<?= $badge_cls ?>"><?= $place ?></span></td>
																	<td class="text-center"><strong><?= intval($p[0]) ?></strong></td>
																	<td class="text-center"><strong><?= intval($p[1]) ?></strong></td>
																	<td class="text-center"><?= $p[3] ?></td>
																	<td class="text-center <?= $overdue_cl ?>"><?= $p[4] ?>&times;</td>
																	<td class="text-center"><?= $p[2] ?></td>
																</tr>
																<?php endif; endforeach; ?>
															</tbody>
														</table>
													</div>
													<small class="text-muted d-block mt-1">
														<strong>Frequency (0&ndash;1):</strong> Recency-weighted — recent draws score higher (last 20 = 3&times;, last 50 = 2&times;, older = 1&times;).
														<strong class="ml-2">Overdue (&times;):</strong> Gap since last seen &divide; avg gap (tiebreaker only).
														<strong class="ml-2">Overall (0&ndash;1):</strong> 40% frequency + 45% Markov transition + 15% overdue &mdash; higher is stronger.
														<span class="text-warning font-weight-bold ml-2">&#9679;</span> &ge;1.0&times; overdue &nbsp;
														<span class="text-danger font-weight-bold">&#9679;</span> &ge;2.0&times; very overdue.
													</small>
													<?php
													elseif (intval($lottery->last_drawn['predicted_digit_sum']) > 0) :
														// Legacy format — scores will recalculate on next visit after draw import
														echo "<p><strong>1st:</strong> Digit Sum <strong>" . intval($lottery->last_drawn['predicted_digit_sum']) . "</strong> &mdash; Winning Sum <strong>" . intval($lottery->last_drawn['predicted_winning_sum']) . "</strong></p>";
														echo "<p class='text-muted'><small>Scores will appear after the next draw is imported.</small></p>";
													else :
														echo "<p>Insufficient data to generate a prediction.</p>";
													endif;
													// --- Short-Cycle Repeat Indicator ---
													$_sr     = isset($lottery->last_drawn['short_repeat']) ? $lottery->last_drawn['short_repeat'] : array();
													$_sr_ds  = (!empty($_sr['ds'])) ? $_sr['ds'] : array();
													$_sr_ws  = (!empty($_sr['ws'])) ? $_sr['ws'] : array();
													if (!empty($_sr_ds) || !empty($_sr_ws)) :
													?>
													<div class="border-top mt-3 pt-2">
														<small class="text-muted d-block mb-1"><strong>Short-Cycle Repeat Pattern</strong> <span class="font-weight-normal">(drawn in last 10, historically repeats within 10, min. 3 confirmed)</span></small>
														<?php foreach ($_sr_ds as $_item) : ?>
														<small class="d-block mt-1">
															<?php if (!empty($_item['from_prediction'])) : ?>
															<span class="badge badge-warning">DS&nbsp;<?= $_item['value'] ?></span>
															<em class="text-muted">(predicted)</em>
															<?php else : ?>
															<span class="badge badge-info">DS&nbsp;<?= $_item['value'] ?></span>
															<?php endif; ?>
															repeated within 10 draws <strong><?= $_item['repeats'] ?></strong> of <?= $_item['occurrences'] ?> times
															(<strong><?= round($_item['rate'] * 100) ?>%</strong>)
															&mdash; last drawn <?= $_item['draws_since'] ?> draw<?= ($_item['draws_since'] != 1 ? 's' : '') ?> ago
														</small>
														<?php endforeach; ?>
														<?php foreach ($_sr_ws as $_item) : ?>
														<small class="d-block mt-1">
															<span class="badge badge-secondary">WS&nbsp;<?= $_item['value'] ?></span>
															repeated within 10 draws <strong><?= $_item['repeats'] ?></strong> of <?= $_item['occurrences'] ?> times
															(<strong><?= round($_item['rate'] * 100) ?>%</strong>)
															&mdash; last drawn <?= $_item['draws_since'] ?> draw<?= ($_item['draws_since'] != 1 ? 's' : '') ?> ago
														</small>
														<?php endforeach; ?>
													</div>
													<?php
													endif;
													?>
												</h5>
											</div>
										</div>
									</div> <!-- card mt-4 mb-4 -->
									<!-- /.card -->
								</div>
								<!-- /.col-md-6 -->
								<div class="col-lg-6 mt-4 glance-col">
									<!-- Last Draw Tile -->
									<div class="card glance-top">
										<div class="card-body" style="padding: 10px 16px;">
											<div style="font-weight: bold; color: #343a40; margin-bottom: 4px; font-size: 0.95em;">
												<i class="fa fa-calendar" aria-hidden="true"></i> Last Draw
											</div>
											<div style="color:#555; font-size:0.85em; margin-bottom:4px;">
												<?php if(!empty($lottery->last_drawn['draw_date'])): ?>
													<?=date('D, M j, Y', strtotime(str_replace('/', '-', $lottery->last_drawn['draw_date'])));?>
												<?php else: ?>
													<span class="text-muted">N/A</span>
												<?php endif; ?>
											</div>
											<div style="display:flex; flex-wrap:wrap; align-items:center; gap:3px;">
												<?php for($__i = 1; $__i <= $lottery->balls_drawn; $__i++): ?>
													<?php if(!empty($lottery->last_drawn['ball'.$__i])): ?>
													<span class="badge badge-dark" style="font-size:0.85em; padding:4px 5px;"><?=(int)$lottery->last_drawn['ball'.$__i];?></span>
													<?php endif; ?>
												<?php endfor; ?>
												<?php if($lottery->extra_ball && !empty($lottery->last_drawn['extra'])): ?>
													<span style="margin:0 2px; color:#888; font-size:0.85em;">+</span>
													<span class="badge badge-secondary" style="font-size:0.85em; padding:4px 5px;"><?=(int)$lottery->last_drawn['extra'];?></span>
												<?php endif; ?>
											</div>
										</div>
									</div>
									<div class="card mt-4">
										<div class="card-header border-0">
											<div class="d-flex justify-content-between">
												<h3 class="card-title">Repeats and Consecutive Numbers</h3>
											</div>
										</div>
										<div class="card-body">
											<div class="d-flex">
												<h5 class="d-flex flex-column">

													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<p class="text-success text-xl">
															<i class="ion ion-ios-refresh-empty"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">REPEATING NUMBERS</span>
														</p>
													</div>
													<!-- /.d-flex -->
													<?php $repeats = $lottery->last_drawn['repeats']; // Iterate into an array
													$repeat_string = explode("|", $repeats);
													$repeat_counts = explode(",", $repeat_string[0]); // These are number of repeats after a range. e.g. 0 = 75, 75 draws.
													$repeat_tops = explode(",", $repeat_string[1]); // These are the top numbers that are known to repeat during a given range
													$repeat_comparisons = max(0, $lottery->last_drawn['actual_count'] - 1);
													$s = " ";
													foreach ($repeat_counts as $c => $t) :
														$repeaters = explode('=', $t);
														if (!empty($repeaters[1])) :
															$s .= '<strong>' . $repeaters[0] . '</strong> Repeaters in <strong>' . $repeaters[1] . "</strong> draws ("
																. intval((($repeaters[1] / $repeat_comparisons) * 100)) . "% of comparisons).<br />";
														endif;
													endforeach;
													echo "<span style='display: inline'>" . $s . "</span>";
													echo '<small class="text-muted d-block">Based on ' . $repeat_comparisons . ' consecutive-draw comparisons within the selected range. ' . (!empty($lottery->extra_included) ? 'The bonus ball counts if it matches the previous bonus ball.' : 'Main numbers only.') . '</small>';
													$s = '';
													foreach ($repeat_tops as $c => $t) :
														$tops = explode('=', $t);
														if (($tops[0] != '0') && ($tops[1] != '0')) $s .= '<strong>' . $tops[0] . '</strong> has occurred <strong>' . $tops[1] . "</strong> times, ";
													endforeach;
													$s = (!empty($s) ? substr($s, 0, -2) . '.' : 'There are no top repeating numbers.<br />');
													echo "<br />";
													echo "<span style='display: inline'>" . $s . "</span>"; ?>
													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<p class="text-success text-xl">
															<i class="ion ion-ios-refresh-empty"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">CONSECUTIVE NUMBERS</span>
														</p>
													</div>
													<!-- /.d-flex -->
													<?php
													$consecs = $lottery->last_drawn['consecutives']; // Iterate into an array
													$consecs_string = explode("|", $consecs);
													$consecs_counts = explode(",", $consecs_string[0]); // These are number of consecutives a range. e.g. 0=75, no consecutives for 75 draws.
													$consecs_last = explode("=", $consecs_string[1]); // This is the last consecutive and the date
													$s = " ";
													foreach ($consecs_counts as $c => $t) :
														$consecutives = explode('=', $t);
														if ($consecutives[1]) :
															$s .= '<strong>' . $consecutives[0] . '</strong> consecutives drawn, <strong> ' . $consecutives[1] . '</strong> times ('
																. intval((($consecutives[1] / $lottery->last_drawn['actual_count']) * 100)) . "% of the time).<br />";
														endif;
													endforeach;
													echo "<span style='display: inline'>" . $s . "</span>";
													$s = '';
													if (($consecs_last[0] != '0') && ($consecs_last[1] != '0')) $s .= '<strong>' . $consecs_last[0] . '</strong> consecutive number(s) were last drawn on: <br /><strong>' . date("l, F j, Y", strtotime(str_replace('/', '-', $consecs_last[1]))) . ".";
													echo "<br />";
													echo "<span style='display: inline'>" . $s . "</span>"; ?>
												</h5>
											</div>
											<!-- /.d-flex -->
										</div>
									</div>
									<!-- /.card -->
									<div class="card mt-4 mb-4 glance-bottom">
										<div class="card-header border-0">
											<h3 class="card-title">Odd / Even Winners & Number Range</h3>
										</div>
										<div class="card-body">
											<div class="d-flex">
												<h5 class="d-flex flex-column">

													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<p class="text-success text-xl">
															<i class="ion ion-ios-refresh-empty"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">ODD / EVEN WINNERS</span>
														</p>
													</div>
													<?php $parity_history = $lottery->last_drawn['parity_history']; // Total Sums
													$parity_string = explode("|", $parity_history);
													$parity_oddeven = explode(",", $parity_string[0]); // These are number of sums with the occurrences. e.g. 152=3, .
													$s = '';
													foreach ($parity_oddeven as $c => $p) :
														$oe = explode('=', $p);
														$s .= 'Odd / Even: <strong>' . $oe[0] . '</strong> has occurred <strong>' . $oe[1] . "</strong> times.<br />";
													endforeach;
													echo "<span style='display: inline'>" . $s . "</span>";
													$s = '';
													if ($parity_string[1] == "0-0") : $s .= "There is currently <strong>NO</strong> low Odd - Even Combinations that 
														has occurred over this range.<br />";
													else:
														$parity_lows = explode(',', $parity_string[1]);
														foreach ($parity_lows as $c => $l):
															switch($c):
															case 0:
																$s .= "The Low odd/even <strong>".$l."</strong> combination ";
																break;
															case 1:
																$s .= " last occurred on <br /><strong>".date("l, F j, Y", strtotime(str_replace('/', '-', $l)))."</strong>.<br />";
															endswitch;
														if($c>1)
														{
															if($c % 2 == 0):
																$s .= "<strong>".$l."</strong> draws had been skipped until drawn on<br />"; 
															else:
																$s .= "<strong>".date("l, F j, Y", strtotime(str_replace('/', '-', $l))).
																"</strong>.<br />"; 
															endif;
														}		
														endforeach;
													endif;
													echo "<br />";
													echo "<span style='display: inline'>" . $s . "</span><br />"; ?>
													<!-- /.d-flex -->
													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<i class="ion ion-ios-cart-outline"></i>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">NUMBER RANGE</span>
														</p>
													</div>
													<?php $number_range = $lottery->last_drawn['range_history'];
													$range_counts = explode(",", $number_range); // These are number of repeats after a range. e.g. 0 = 75, 75 draws.
													$s = 'This is the difference between (Highest Ball) <strong>Ball '.$lottery->balls_drawn.'</strong> and (Lowest Ball) 
													<strong>Ball 1</strong>.<br /><br />';
													foreach ($range_counts as $c => $nr) :
														$tops = explode('=', $nr);
														$s .= '<strong>' . $tops[0] . '</strong> has occurred <strong>' . $tops[1] . "</strong> times, ";
													endforeach;
													$s = (!empty($s) ? substr($s, 0, -2) . '.' : 'There are no Number Ranges available.<br />');
													echo "<br />";
													echo "<style='display: inline'>" . $s . "</style><br /><br />"; ?>
													<!-- /.d-flex -->
													<div class="d-flex justify-content-between align-items-center border-bottom mb-3">
														<p class="text-success text-xl">
															<i class="ion ion-ios-refresh-empty"></i>
														</p>
														<p class="d-flex flex-column text-right">
															<span class="text-muted">ADJACENT CONSECUTIVES</span>
														</p>
													</div>
													<?php 
													// Get adjacent consecutives data from highlights
													$adjacents_data = isset($lottery->highlights['adjacents']) ? $lottery->highlights['adjacents'] : '';
													if (!empty($adjacents_data)) {
														// Parse the adjacents data format: "1=5,2=3,3=7|max_info"
														$parts = explode('|', $adjacents_data);
														$main_part = isset($parts[0]) ? $parts[0] : '';
														
														if ($main_part) {
															$pairs = explode(',', $main_part);
															$adjacents_stats = [];
															
															foreach ($pairs as $pair) {
																$kv = explode('=', $pair);
																if (count($kv) == 2) {
																	$adj_num = (int)trim($kv[0]);
																	$total = (int)trim($kv[1]);
																	if ($total > 0) {
																		$adjacents_stats[] = [
																			'adj_num' => $adj_num,
																			'next_num' => $adj_num + 1,
																			'total' => $total
																		];
																	}
																}
															}
															
															// Sort by total descending to show most frequent first
															usort($adjacents_stats, function($a, $b) {
																return $b['total'] <=> $a['total'];
															});
															
															// Display the statistics
															echo '<br />';
															foreach ($adjacents_stats as $stat) {
																echo 'Ball <strong>' . $stat['adj_num'] . '</strong> & Ball <strong>' . $stat['next_num'] . '</strong> occurred <strong>' . $stat['total'] . '</strong> times.<br />';
															}
														} else {
															echo '<br />No adjacent consecutives data available.<br />';
														}
													} else {
														echo '<br />No adjacent consecutives data available.<br />';
													}
													?>
												</h5>
											</div>
											<!-- /.d-flex -->
										</div>
									</div>
									<div class="card mt-4 mb-4">
										<div class="card-header border-0 historic-sums-header">
											<h3 class="card-title historic-sums-title">Historic Digit Sums &amp; Sums - Last <?= number_format($lottery->historic_sums['total_draws']); ?> Draws</h3>
										</div>
										<div class="card-body">
											<div class="table-responsive">
												<table class="table table-sm table-bordered historic-sums-table" style="font-size:0.88rem;">
													<thead class="thead-light">
														<tr>
															<th class="text-center">Place</th>
															<th class="text-center">Winning Digit Sum</th>
															<th class="text-center">Winning Sum</th>
															<th class="text-center">Occurrences</th>
															<th class="text-center">Average Draws per Pair Hit</th>
														</tr>
													</thead>
													<tbody>
														<?php foreach ($lottery->historic_sums['rows'] as $idx => $historic_row): ?>
															<tr<?= $idx === 0 ? ' class="table-warning"' : ''; ?>>
																<td class="text-center"><span class="<?= $place_badges[$places[$idx]]; ?>"><?= $places[$idx]; ?></span></td>
																<td class="text-center"><strong><?= $historic_row['digit_sum']; ?></strong></td>
																<td class="text-center"><strong><?= $historic_row['winning_sum']; ?></strong></td>
																<td class="text-center"><?= number_format($historic_row['pair_count']); ?></td>
																<td class="text-center">1 in <?= number_format($lottery->historic_sums['total_draws'] / $historic_row['pair_count'], 2); ?></td>
															</tr>
														<?php endforeach; ?>
														<?php if (empty($lottery->historic_sums['rows'])): ?>
															<tr><td colspan="5" class="text-center">No qualifying draws available.</td></tr>
														<?php endif; ?>
													</tbody>
												</table>
											</div>
											<small class="text-muted d-block mt-2">
												<?= !empty($lottery->extra_draws) ? 'Main and extra draws included.' : 'Main draws only.'; ?>
												Uses the selected Draw Range; bonus balls are not included.
												Top three digit-sum and winning-sum combinations, ranked by occurrences.
												Occurrences count draws with the exact Winning Digit Sum and Winning Sum shown together.
												Average = draws used / occurrences. Ties use the lower digit sum, then winning sum.
											</small>
										</div>
									</div>
									<!-- /.col-md-6 -->
								</div>
								<!-- /.row -->
							</div>
							<!-- /.container-fluid -->
						</div>
						<!-- /.content -->
					</div>
				</div>
			</div>
		</div>
</section>