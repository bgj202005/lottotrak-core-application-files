<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class History extends Admin_Controller {
	
	public function __construct() 
    {
		 parent::__construct();

		 $this->load->dbforge();	 $this->load->model('lotteries_m');
	 $this->load->model('statistics_m');
	 $this->load->model('history_m');
	 $this->load->model('predictions_m');
	 
	 // Load new specialized models
	 $this->load->model('combination_files_m');
	 $this->load->model('lottery_data_m');
	 $this->load->model('lottery_statistics_m');
	 $this->load->model('number_generation_m');
	 $this->load->model('combination_filters_m');
	 $this->load->model('math_utilities_m');
	 
	 $this->load->model('maintenance_m');
		 $this->load->helper('file');
		 $this->load->helper('html');
		 //$this->output->enable_profiler(TRUE);
	}

	/**
	 * Lists the Lotteries with At a Glance, Calculate and Results
	 * 
	 * 
	 * @param	none
	 * @return 	none	
	 * */
	public function index()
	{
		// Fetch only enabled lotteries from the database
		$this->data['lotteries'] = $this->lotteries_m->get_enabled();
		foreach($this->data['lotteries'] as $lottery) 
		{
			$tbl_name = $this->lotteries_m->lotto_table_convert($lottery->lottery_name);

			$lottery->last_date = $this->statistics_m->last_date($tbl_name);
			$lottery->last_draw = $this->statistics_m->last_draw($tbl_name, $lottery->balls_drawn, $lottery->extra_ball);
			
			// Get draw count for minimum range checking
			$lottery->draw_count = $this->lotteries_m->count_draws_db($lottery->lottery_name);
			if ($lottery->draw_count === FALSE) $lottery->draw_count = 0;
			
			// Get prediction_min_range (default to 100 if not set)
			$lottery->prediction_min_range = isset($lottery->prediction_min_range) && $lottery->prediction_min_range > 0 
				? intval($lottery->prediction_min_range) 
				: 100;
			
			// Calculate required draws based on prediction range
			$lottery->required_draws = $lottery->prediction_min_range * 2;
			
			// Check if minimum draw requirement is met
			$lottery->min_draws_met = ($lottery->draw_count >= $lottery->required_draws);
			
			// "Needs recalc" badges must use the SAME authoritative, uncached DB check as recalc()
			// itself, not the 2-hour file cache behind followers_exists()/h_w_c_exists()/friends_exists()
			// (a cache ->delete() on one app server/worker never reaches other workers' local cache files).
			$draw_id_for_check = $this->statistics_m->last_id($tbl_name);
			$needs_recalc = $draw_id_for_check ? $this->statistics_m->recalc_update($lottery->id, $draw_id_for_check) : true;
			$lottery->needs_followers_recalc = $needs_recalc;
			$lottery->needs_hwc_recalc = $needs_recalc;
			$lottery->needs_friends_recalc = $needs_recalc;
			
			$c = $this->statistics_m->lottery_rows($tbl_name);
			if($c>100) $c = 100;
		}

		if ($this->session->flashdata('message')) $this->data['message'] = $this->session->flashdata('message');
		else $this->data['message'] = '';
		// Load the view
		$this->data['current'] = $this->uri->segment(2); // Sets the Statistics menu
		$this->session->set_userdata('uri', 'admin/'.$this->data['current']);
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);	// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);	// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	 
		$this->data['subview'] = 'admin/dashboard/history/index';
		$this->data['history'] = $this;				// Access the methods in the view
		$this->load->view('admin/_layout_main', $this->data);
	}
	/**
	 * Checks the status of the frontend of the website for maintenance mode or "live", 
	 * if maintenance mode then turn the site 'live' or 'live',
	 * turn the site into maintenance mode
	 * @param	$id
	 * @return 	none	
	 * */
	public function glance($id)
	{
		$this->data['message'] = '';	// Defaulted to No Error Messages
		$this->data['lottery'] = $this->lotteries_m->get($id);
		$old_range = 0;
		
		// Retrieve the lottery table name for the database
		$tbl_name = $this->lotteries_m->lotto_table_convert($this->data['lottery']->lottery_name);

		// Check to see if the actual table exists in the db?
		$draw_db = $this->lotteries_m->last_draw_db($tbl_name);
		if (!$draw_db)
		{
			$this->session->set_flashdata('message', 'There is an INTERNAL error with this lottery. '.$tbl_name.' Does not exist. Create the Lottery Database now.');
			redirect('admin/history');
		}
		elseif(is_null($draw_db->sum_draw)&&is_null($draw_db->sum_digits)&&is_null($draw_db->even)&&is_null($draw_db->odd)&&is_null($draw_db->range_draw)
		&&is_null($draw_db->repeat_decade)&&is_null($draw_db->repeat_last))
		{
			$this->session->set_flashdata('message', $this->data['lottery']->lottery_name.' has been updated and the STATISTICS must be CALCULATED. 
			Please go to Statistics and View Lottery Stats on the menu.');
			redirect('admin/history');
		}
		elseif(!$draw_db=='no draws') 
		{
			$this->session->set_flashdata('message', 'There is an INTERNAL error with this lottery. '.$tbl_name.' Does exist. However, there arte no draws with this lottery');
			redirect('admin/history');
		}

		if(!$this->statistics_m->lottery_stats_exist($tbl_name)) 
		{
			$this->session->set_flashdata('message', 'There are NO Statistics Calculated yet. They need to be Calculated in Statistics.');
			redirect('admin/history'); 
		}

		// Check if lottery highlights need updating and update if necessary
		$this->load->model('prize_m');
		$highlight_check = $this->prize_m->check_and_update_lottery_highlights($id);
		
		// Set message based on highlight check result
		if ($highlight_check['status'] === 'updated') {
			$this->data['message'] = $highlight_check['message'];
		} elseif ($highlight_check['status'] === 'error') {
			$this->session->set_flashdata('message', $highlight_check['message']);
			redirect('admin/history');
		}
		
		// Load lottery highlights for display
		$this->load->model('predictions_m');
		$this->data['lottery']->highlights = $this->predictions_m->get_lottery_highlights($id);

		$all = $this->lotteries_m->db_row_count($tbl_name); // Return the total number of draws for this lottery
		
		// Get filtered counts for dropdown
		$this->db->reset_query();
		$all_regular = $this->db->where('extra <>', 0)->count_all_results($tbl_name); // Count of regular draws only
		
		// Check glance to determine current extra_draws setting
		$temp_glance = $this->history_m->glance_exists($id);
		$display_all = (!empty($temp_glance) && $temp_glance->extra_draws) ? $all : $all_regular;
		
		if($display_all>100)
		{
			$interval = intval($display_all / 100); // Create the drop down in multiples of 100 and typecast to an integer value (truncates the floating point portion)
			if(!$interval) $interval = 1;	// 1 to 100 draws
		}
		else
		{
			$interval = 0;
		}
		$new_range = $this->uri->segment(5,0); 						// Return segment range
		$glance = FALSE;											// Always FALSE as default
		$bln_chg = FALSE;											// Boolean Change Flag, Only these three conditions result in a recalculation: 
																	// Change in range, Change in Extra Draw, Change in Extra Ball									
		$old_range = ($old_range < 100 ? $all : 100);

		$glance = $this->history_m->glance_exists($id);
		if(empty($glance)) 
		{
			$new_range = $old_range; 								// If no prior record
			$this->data['lottery']->extra_included = 0; 			// Defaults at No Extra Ball and No Extra Draws
			$this->data['lottery']->extra_draws = 0;
			$bln_chg = TRUE;										// No Data exists. A change must occur
		}
		else																				
		{
			// #1 First Change Result - Check for checkbox actions first (segment 5)
			if($this->uri->segment(5)=='extra') 
				{
					// Toggle extra_included independently
					if($glance->extra_included) 
					{
						$this->data['lottery']->extra_included = 0; // Turn off Extra Included
					}
					else
					{
						$this->data['lottery']->extra_included = 1; // Turn on Extra Included
					}
					// Preserve the current state of extra_draws
					$this->data['lottery']->extra_draws = $glance->extra_draws;
					$new_range = $glance->range;
					$bln_chg = TRUE;
				}
				// #2 Second Change Result
			elseif($this->uri->segment(5)=='draws') 
				{
					// Toggle extra_draws independently
					if($glance->extra_draws) 
					{
						$this->data['lottery']->extra_draws = 0; // Turn off Extra Draws
					}
					else
					{
						$this->data['lottery']->extra_draws = 1; // Turn on Extra Draws
					}
					// Preserve the current state of extra_included
					$this->data['lottery']->extra_included = $glance->extra_included;
					$new_range = $glance->range;
					$bln_chg = TRUE;
				}
			// #3 Third Change Result - Range changes
			elseif($new_range) // Has a change in the range occurred?
			{
				$bln_chg = TRUE; // Change in the range?
				$this->data['lottery']->extra_included = $glance->extra_included;
				$this->data['lottery']->extra_draws = $glance->extra_draws;
			} // if($new_range) 
			else 
			{
				$new_range = $glance->range;
				$this->data['lottery']->extra_included = $glance->extra_included;
				$this->data['lottery']->extra_draws = $glance->extra_draws;
			}
		} // if(!empty($glance))	
		
		// Recalculate display_all based on final checkbox state
		$display_all = $this->data['lottery']->extra_draws ? $all : $all_regular;

		// A saved range of All Draws stays All Draws as the draws build or the extra draws are toggled
		if(!empty($glance) && !ctype_digit((string) $this->uri->segment(5)))
		{
			$prev_all = $this->lotteries_m->qualifying_draw_count($tbl_name, !empty($glance->extra_draws), (isset($glance->draw_id) ? $glance->draw_id : NULL));
			if($prev_all > 0 && intval($glance->range) >= $prev_all && $new_range != $display_all)
			{
				$new_range = $display_all;
				$bln_chg = TRUE;
			}
		}
		
		// Adjust new_range if it exceeds available draws
		if($new_range > $display_all) {
			$new_range = $display_all;
		}
		
		// Keep Last 100 available even when the Prediction Start Range is 100; retain Last 50 for a start range of 25.
		$start_range = (isset($this->data['lottery']->prediction_min_range) && intval($this->data['lottery']->prediction_min_range) > 0) ? intval($this->data['lottery']->prediction_min_range) : 100;
		$range_options = $this->lotteries_m->draw_range_options(min($start_range * 2, 100), $display_all);
		$interval = count($range_options);
		
		$sel_range = ($new_range>100 ? $sel_range = intval($new_range / 100) : $sel_range = 1);
		$this->data['lottery']->last_drawn = (array) $draw_db;			// Seed with the raw last draw row (draw_date, ballN, extra, etc.)
		$this->data['lottery']->last_drawn['interval'] = $interval;		// Number of "Last N" choices before All Draws
		$this->data['lottery']->last_drawn['options'] = $range_options;
		$this->data['lottery']->last_drawn['sel_range'] = $sel_range;	// What was selected for the range in the previous page
		$this->data['lottery']->last_drawn['range'] = $new_range;
		$this->data['lottery']->last_drawn['all'] = $display_all; // Use filtered count based on checkbox state
		$this->data['lottery']->last_drawn['all_total'] = $all; // Store total count for reference
		$this->data['lottery']->last_drawn['all_regular'] = $all_regular; // Store regular draws count
		$drawings = $this->history_m->load_history($tbl_name, $id, $new_range, $this->data['lottery']->extra_draws);
		if(!$drawings)
		{
			$this->session->set_flashdata('message', 'Problem loading draws for the last'.$new_range.' draws. Make sure there is a minimum of 100 draws and statistics available.');
			redirect('admin/history'); 
		}
		// Store the actual count of filtered draws
		$this->data['lottery']->last_drawn['actual_count'] = count($drawings);
		$historic = $this->history_m->historic_sums_history($drawings, $tbl_name);
		if ($historic === FALSE)
		{
			$this->session->set_flashdata('message', 'Could not calculate historic sums. Make sure statistics are calculated for every draw in the selected range in Statistics.');
			redirect('admin/history');
		}
		$this->data['lottery']->historic_sums = $historic;
		$historic_changed = empty($glance)
			|| !isset($glance->historic_digit_sum, $glance->historic_sum)
			|| $glance->historic_digit_sum !== $historic['historic_digit_sum']
			|| $glance->historic_sum !== $historic['historic_sum'];
		/**** At A Glance Statistics Analysis Methods up to the latest draw *****/
		$this->data['lottery']->last_drawn['trends'] = ((!empty($glance)&&!$bln_chg) ? $glance->trends : $this->history_m->trend_history($drawings, $this->data['lottery']->balls_drawn, $this->data['lottery']->extra_included));
		$this->data['lottery']->last_drawn['repeats'] = $this->history_m->repeat_history($drawings, $this->data['lottery']->balls_drawn, $this->data['lottery']->extra_included);
		$repeats_changed = empty($glance) || $glance->repeats !== $this->data['lottery']->last_drawn['repeats'];
		$this->data['lottery']->last_drawn['consecutives'] = ((!empty($glance)&&!$bln_chg) ? $glance->consecutives : $this->history_m->consecutive_history($drawings, $this->data['lottery']->balls_drawn, $this->data['lottery']->extra_draws, $this->data['lottery']->extra_included));		
		$this->data['lottery']->last_drawn['adjacents'] = ((!empty($glance)&&!$bln_chg) ? $glance->adjacents : $this->history_m->adjacents_history($drawings, $this->data['lottery']->balls_drawn));
		$this->data['lottery']->last_drawn['sums_history'] = ((!empty($glance)&&!$bln_chg) ? $glance->winning_sums : $this->history_m->sums_history($drawings));		
		$this->data['lottery']->last_drawn['digits_history'] = ((!empty($glance)&&!$bln_chg) ? $glance->winning_digits : $this->history_m->digits_history($drawings));
		$this->data['lottery']->last_drawn['range_history'] = ((!empty($glance)&&!$bln_chg) ? $glance->number_range : $this->history_m->range_history($drawings, $this->data['lottery']->balls_drawn));
		$this->data['lottery']->last_drawn['parity_history'] = ((!empty($glance)&&!$bln_chg) ? $glance->parity : $this->history_m->parity_history($drawings, $this->data['lottery']->balls_drawn, $this->data['lottery']->extra_draws, $tbl_name));	
		if(!$this->data['lottery']->last_drawn['parity_history'])
		{
			$this->session->set_flashdata('message', 'Problem retrieving the odd / even combinations for the last '.$new_range.' draws. Please check the '.$tbl_name.' database.');
			redirect('admin/history'); 
		}
		// Digit Sum Prediction: use cache only if scores already exist in the new 5-part format.
		// If the stored runners_up is missing or in legacy format (no scores), recalculate now
		// using the raw draws already in memory, then save just the prediction fields immediately.
		$_cached_runners = (isset($glance->predicted_runners_up) ? $glance->predicted_runners_up : '');
		$_has_scores     = (!empty($_cached_runners) && count(explode('=', explode(',', $_cached_runners)[0])) === 5);
		if (!empty($glance) && !$bln_chg && isset($glance->predicted_digit_sum) && $_has_scores)
		{
			// Fully cached — all three scores present, no calculation needed
			$_prediction = array(
				'predicted_digit_sum'   => $glance->predicted_digit_sum,
				'predicted_winning_sum' => $glance->predicted_winning_sum,
				'predicted_runners_up'  => $_cached_runners
			);
		}
		else
		{
			// Calculate fresh (new draw, changed settings, or legacy record without scores)
			$_prediction = $this->history_m->digit_sum_prediction(
				$this->data['lottery']->last_drawn['digits_history'],
				$this->data['lottery']->last_drawn['sums_history'],
				$drawings,
				$tbl_name,
				$id,
				$this->data['lottery']->extra_draws
			);
			// Save prediction fields immediately if glance record exists but scores were missing
			if (!empty($glance) && !$bln_chg && !$_has_scores)
			{
				$this->history_m->glance_prediction_save($id, $_prediction);
			}
		}
		$this->data['lottery']->last_drawn['predicted_digit_sum']   = $_prediction['predicted_digit_sum'];
		$this->data['lottery']->last_drawn['predicted_winning_sum'] = $_prediction['predicted_winning_sum'];
		$this->data['lottery']->last_drawn['predicted_runners_up']  = $_prediction['predicted_runners_up'];
		// Short-cycle repeat indicator — always computed fresh from current draw window (lightweight)
		// Also pass top-3 predicted DS values so the best prediction candidate with a repeat pattern is included
		$_runners_raw = isset($_prediction['predicted_runners_up']) ? $_prediction['predicted_runners_up'] : '';
		$_predicted_ds_vals = array();
		if (!empty($_runners_raw))
		{
			foreach (explode(',', $_runners_raw) as $_entry)
			{
				$_parts = explode('=', $_entry);
				if (!empty($_parts[0]) && intval($_parts[0]) > 0) $_predicted_ds_vals[] = intval($_parts[0]);
			}
		}
		$this->data['lottery']->last_drawn['short_repeat'] = $this->history_m->short_repeat_indicator($drawings, 10, 3, $_predicted_ds_vals);
		/***** End of Statistic Calculations ******/
		$aag = array(
			'range'					=> $new_range,
			'trends'				=> $this->data['lottery']->last_drawn['trends'],
			'repeats'				=> $this->data['lottery']->last_drawn['repeats'],
			'consecutives'			=> $this->data['lottery']->last_drawn['consecutives'],
			'adjacents'				=> $this->data['lottery']->last_drawn['adjacents'],
			'winning_sums'			=> $this->data['lottery']->last_drawn['sums_history'],
			'winning_digits'		=> $this->data['lottery']->last_drawn['digits_history'],
			'number_range'			=> $this->data['lottery']->last_drawn['range_history'],
			'parity'				=> $this->data['lottery']->last_drawn['parity_history'],
			'predicted_digit_sum'	=> $this->data['lottery']->last_drawn['predicted_digit_sum'],
			'predicted_winning_sum'	=> $this->data['lottery']->last_drawn['predicted_winning_sum'],
			'predicted_runners_up'	=> $this->data['lottery']->last_drawn['predicted_runners_up'],
			'historic_digit_sum'		=> $historic['historic_digit_sum'],
			'historic_sum'			=> $historic['historic_sum'],
			'draw_id'				=> $draw_db->id,
			'lottery_id'			=> $id,
			'extra_included'		=> $this->data['lottery']->extra_included,
			'extra_draws'			=> $this->data['lottery']->extra_draws
		); // $aag - At A Glance Data
		if($bln_chg || $historic_changed || $repeats_changed)
		{
			if(!$this->history_m->glance_data_save($aag, $glance))
			{
				$this->session->set_flashdata('message', 'There is a problem saving the at a Glance Statistics to the database.');
				redirect('admin/history'); 
			}
		}	
		unset($drawings);	// Free up Memory
		unset($glance);
		$this->data['current'] = $this->uri->segment(2); // Sets the Admins Menu Highlighted
		$this->session->set_userdata('uri', 'admin/'.$this->data['current'].'/glance'.($id ? '/'.$id : ''));
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);		// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);		// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	
		$this->data['subview']  = 'admin/dashboard/history/glance';
		$this->data['stat_method'] = $this;									// Access the methods in the view
		$this->load->view('admin/_layout_main', $this->data);
	}
	/**
	 * Calculates the win history based on the h-w-c's, followers, and friends.  The Numbers are selected from
	 * the outputs for these methods and put into a full wheeling table.  The correctly drawn numbers from the
	 * next draw are compared with the wheeling table tickets.  The wins will be updated based on the prize cateogory.
	 * 
	 * @param	integer		$id		Lottery id
	 * @return 	none	
	 * */
	public function calculate($id)
	{
		// Fetch only enabled lotteries from the database
		$this->data['lotteries'] = $this->lotteries_m->get_enabled();
		foreach($this->data['lotteries'] as $lottery) 
		{
			$tbl_name = $this->lotteries_m->lotto_table_convert($lottery->lottery_name);

			$lottery->last_date = $this->statistics_m->last_date($tbl_name);
			$lottery->last_draw = $this->statistics_m->last_draw($tbl_name, $lottery->balls_drawn, $lottery->extra_ball);
			$c = $this->statistics_m->lottery_rows($tbl_name);
			if($c>100) $c = 100;
		}
		if ($this->session->flashdata('message')) $this->data['message'] = $this->session->flashdata('message');
		else $this->data['message'] = '';
		// Load the view
		$this->data['current'] = $this->uri->segment(2); // Sets the Statistics menu
		$this->session->set_userdata('uri', 'admin/'.$this->data['current']);
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);	// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);	// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	 
		$this->data['subview'] = 'admin/dashboard/history/index';
		$this->data['history'] = $this;				// Access the methods in the view
		$this->load->view('admin/_layout_main', $this->data);
	}

	/**
	 * Display the win history based on the hots, warms, colds positional hits.  
	 * 
	 * @param	integer		$id		Lottery id
	 * @return 	none	
	 * */
	public function h_w_c($id)
	{
		// Fetch the selected lottery from the database
		$this->data['message'] = '';						// Defaulted to No Error Messages
															//if the form was submitted, the database values will compared to the submitted ones.
		$this->data['lottery'] = $this->lotteries_m->get($id);
		// Retrieve the lottery table name for the database
		$tbl_name = $this->lotteries_m->lotto_table_convert($this->data['lottery']->lottery_name);
		
		// Check draw count for minimum range requirement
		$draw_count = $this->lotteries_m->count_draws_db($this->data['lottery']->lottery_name);
		if ($draw_count === FALSE) $draw_count = 0;
		
		// Get prediction_min_range (default to 100 if not set)
		$prediction_min_range = isset($this->data['lottery']->prediction_min_range) && $this->data['lottery']->prediction_min_range > 0 
			? intval($this->data['lottery']->prediction_min_range) 
			: 100;
		
		// Calculate required draws based on prediction range
		$required_draws = $prediction_min_range * 2;
		
		// Check if minimum draw requirement is met
		if ($draw_count < $required_draws) {
			$this->session->set_flashdata('message', 'The minimum of ' . $required_draws . ' draws has NOT BEEN MET for H-W-C calculations. Please add more draw data to this lottery.');
			redirect('admin/history');
		}
		
		// Check if H-W-C data has been calculated
		$hwc_check = $this->statistics_m->h_w_c_exists($id);
		if (is_null($hwc_check) || empty($hwc_check['hots']) || empty($hwc_check['warms']) || empty($hwc_check['colds']) || $hwc_check['draw_id'] == 0) {
			$this->session->set_flashdata('message', 'H-W-C data needs to be calculated. Please go to Statistics page and check the ReCalc checkbox for this lottery.');
			redirect('admin/history');
		}
		
		$drawn = $this->data['lottery']->balls_drawn;		// Get the number of balls drawn for this lottory, Pick 5, Pick 6, Pick 7, etc.
		$max_ball = $this->data['lottery']->maximum_ball;	// Get the highest ball drawn for this lottery, e.g. 49 in Lottery 649, 50 in Lottomax
		// duplicate extra ball flag
		$dup = $this->data['lottery']->duplicate_extra_ball;  // duplicate_extra_ball  = TRUE (1) lotteries
		// Check to see if the actual table exists in the db?
		if (!$this->lotteries_m->lotto_table_exists($tbl_name))
		{
			$this->session->set_flashdata('message', 'There is an INTERNAL error with this lottery. '.$tbl_name.' Does not exist. Create the Lottery Database now.');
			redirect('admin/statistics');
		}
		$last_drawn = $this->lotteries_m->last_draw_db($tbl_name);
		$ld = $last_drawn->draw_date;				// Return last draw date
		$day = $this->lotteries_m->return_day($ld);	// Returns the day of draw, Saturday, Sunday, etc.
		$this->data['lottery']->next_draw_date = $this->lotteries_m->next_date($this->data['lottery'], $day, $ld);
		$this->data['lottery']->last_drawn = (array) $last_drawn;	// Retrieve the last drawn numbers and draw date
		
		// Get prize group profile and set valid prize categories for filtering
		$p_group = $this->statistics_m->prize_group_profile($id);
		$p_group = $this->statistics_m->prizes_only($p_group, $this->data['lottery']->extra_ball);
		$this->data['lottery']->valid_prize_categories = array_keys($p_group);
		
		// DEBUG: Log valid prize categories
		log_message('error', "H-W-C valid_prize_categories for lottery_id=$id: " . print_r($this->data['lottery']->valid_prize_categories, true));
		
		$h_w_c = $this->statistics_m->h_w_c_exists($id);
		if(!is_null($h_w_c))	// Existing HWC?
		{
			$range = $h_w_c['range'];
			$hwc_history = $this->statistics_m->hwc_history_exists($id);
			if ($dup && $hwc_history) {
				$hwc_history = $this->statistics_m->refresh_hwc_extra_positions($this->data['lottery'], $h_w_c, $hwc_history);
			}
			if(!is_null($hwc_history)) // Correct Lottery & Range?
			{
				$draw = array(); 		// Temporary draw array
				$positions = array();	// Temporary position array
				$positions_last = array();	// Temporary position from last array
				// Use the H-W-C settings from the database, NOT hard-coded duplicate_extra_ball flag
				$extra_included_setting = $h_w_c['extra_included'];
				// Pass the correct duplicate_extra_ball flag (not extra_included) to onlydrawn
				// onlydrawn expects: ($draw_data, $has_extra_ball, $is_duplicate_extra_ball_system)
				// For independent / duplicate extra ball lotteries, the extra ball is a separate pool and
				// must NEVER be merged into the main-ball match array — otherwise a main ball that shares
				// the same numeric value as the extra ball gets falsely flagged as a winning match.
				$draw = $this->history_m->onlydrawn($this->data['lottery']->last_drawn, ($extra_included_setting && !$dup) ? $this->data['lottery']->extra_ball : 0, $dup);
				$hots = $h_w_c['h_count'];
				$warms = $h_w_c['w_count'];
				$colds = $h_w_c['c_count'];
				$this->data['lottery']->H = $hots;  // Number of Hots Distributed e.g. 16 Hots
				$this->data['lottery']->W = $warms; // Number of Warms Distributed e.g 18 Colds
				$this->data['lottery']->C = $colds; // Number of colds Distributed e.g 18 Colds
				$this->data['lottery']->extra_included = $h_w_c['extra_included'];
				$this->data['lottery']->extra_draws = $h_w_c['extra_draws'];
				$this->data['lottery']->last_drawn['range'] = $h_w_c['range'];
				$this->data['lottery']->prediction_pool = isset($h_w_c['prediction_pool']) ? $h_w_c['prediction_pool'] : 18; // Default to 18 if not set
				$strhots_last = $h_w_c['hots_last']; 		// Pull from DB
				$strwarms_last = $h_w_c['warms_last'];	// All counts for Hots, Warms, Colds
				$strcolds_last = $h_w_c['colds_last'];
				$strhots = $h_w_c['hots']; 		// Pull from DB
				$strwarms = $h_w_c['warms'];	// All counts for Hots, Warms, Colds
				$strcolds = $h_w_c['colds'];
				$strdupextra = $h_w_c['dupextra'];
				$strdupextra_last = $h_w_c['dupextra_last'];
				$hots = explode(",", $strhots); // Convert to Arrays
				$warms = explode(",", $strwarms); 
				$colds = explode(",", $strcolds);
				$hots_last = explode(",", $strhots_last); // Convert to Arrays
				$warms_last = explode(",", $strwarms_last); 
				$colds_last = explode(",", $strcolds_last); 
				if(!empty($strdupextra)) {
					$dupextra = explode(",", $strdupextra);
					$dupextra_last = explode(",", $strdupextra_last);
				}
				if ($dup) {
					$minimum = !empty($this->data['lottery']->minimum_extra_ball) ? (int)$this->data['lottery']->minimum_extra_ball : 1;
					$maximum = (int)$this->data['lottery']->maximum_extra_ball;
					$dupextra = array();
					$dupextra_last = array();
					foreach ($this->statistics_m->hwc_extra_ranking($strdupextra, $minimum, $maximum) as $ball => $count) {
						$dupextra[] = $ball.'='.$count;
					}
					foreach ($this->statistics_m->hwc_extra_ranking($strdupextra_last, $minimum, $maximum) as $ball => $count) {
						$dupextra_last[] = $ball.'='.$count;
					}
				}
				// Iterate Hots from last draw
				$pos = 0;
				foreach($hots_last as $all_hots)
				{
					$n = strstr($all_hots, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($all_hots, '='), 1); // Strip off to the left of the equal sign count
					if(!in_array($n,$draw))
					{
						$this->data['lottery']->hots_last[$n] = $c;
					}
					else
					{
						$this->data['lottery']->hots_last[$n.'*'] = $c;
						$positions_last[$pos.'h'] = 'h';
					}
					$pos++;
				}
				// Iterate Hots for next draw
				$pos = 0;
				foreach($hots as $all_hots)
				{
					$n = strstr($all_hots, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($all_hots, '='), 1); // Strip off to the left of the equal sign count
					if(!in_array($n,$draw))
					{
						$this->data['lottery']->hots[$n] = $c;
					}
					else
					{
						$this->data['lottery']->hots[$n.'*'] = $c;
						$positions[$pos.'h'] = 'h';
					}
					$pos++;
				}
				// Interate Warms for last draw
				$pos = 0;
				foreach($warms_last as $all_warms)
				{
					$n = strstr($all_warms, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($all_warms, '='), 1); // Strip off to the left of the equal sign count
					if(!in_array($n,$draw))
					{
						$this->data['lottery']->warms_last[$n] = $c;
					}
					else
					{
						$this->data['lottery']->warms_last[$n.'*'] = $c;
						if(!isset($positions_last[$pos.'w'])) $positions_last[$pos.'w'] = 'w';
					}
					$pos++;
				}
				// Interate Warms for next draw
				$pos = 0;
				foreach($warms as $all_warms)
				{
					$n = strstr($all_warms, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($all_warms, '='), 1); // Strip off to the left of the equal sign count
					if(!in_array($n,$draw))
					{
						$this->data['lottery']->warms[$n] = $c;
					}
					else
					{
						$this->data['lottery']->warms[$n.'*'] = $c;
						if(!isset($positions[$pos.'w'])) $positions[$pos.'w'] = 'w';
					}
					$pos++;
				}
				// Iterate Colds for last draw
				$pos = 0;
				foreach($colds_last as $all_colds)
				{
					$n = strstr($all_colds, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($all_colds, '='), 1); // Strip off to the left of the equal sign count
					if(!in_array($n,$draw))
					{
						$this->data['lottery']->colds_last[$n] = $c;
					}
					else
					{
						$this->data['lottery']->colds_last[$n.'*'] = $c;
						if(!isset($positions_last[$pos.'c'])) $positions_last[$pos.'c'] = 'c';
					}
					$pos++;
				}
				// Iterate Colds for last next
				$pos = 0;
				foreach($colds as $all_colds)
				{
					$n = strstr($all_colds, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($all_colds, '='), 1); // Strip off to the left of the equal sign count
					if(!in_array($n,$draw))
					{
						$this->data['lottery']->colds[$n] = $c;
					}
					else
					{
						$this->data['lottery']->colds[$n.'*'] = $c;
						if(!isset($positions[$pos.'c'])) $positions[$pos.'c'] = 'c';
					}
					$pos++;
				}
				if (!empty($dupextra)) // Only if there is the duplicate extra in this lottery?
				{
					// Iterate Extra Numbers that can have duplicates of the main balls
					foreach($dupextra as $all_dupextra)
					{
						$n = strstr($all_dupextra, '=', TRUE); 				// Strip off the ball drawn to the right of the equal sign
						$c = substr(strstr($all_dupextra, '='), 1); 		// Strip off to the left of the equal sign count
						$this->data['lottery']->dupextra[$n] = $c; 
					}
				}
				if (!empty($dupextra_last)) // Only if there is the duplicate extra in this lottery?
				{	
					foreach($dupextra_last as $all_dupextra_last)
					{
						$n = strstr($all_dupextra_last, '=', TRUE); 		// Strip off the ball drawn to the right of the equal sign
						$c = substr(strstr($all_dupextra_last, '='), 1); 	// Strip off to the left of the equal sign count
						$this->data['lottery']->dupextra_last[$n] = $c; 
					}
				}
			// Pull the winning positions for the Hots, Warms, Colds from last draw
				$strpositions_last = $hwc_history['position_last'];
				$heat_position_last = explode("|", $strpositions_last); // Split into arrays of heat_position, 0, 1, 2
				$hotpos_last = explode(">", $heat_position_last[0]);	 	// Hots
				$warmpos_last = explode(">", $heat_position_last[1]);	 	// Warms
				$coldpos_last = explode(">", $heat_position_last[2]); 	// Colds
				$hot_hits_last = explode(",", $hotpos_last[1]);
				$warm_hits_last = explode(",", $warmpos_last[1]);
				$cold_hits_last = explode(",", $coldpos_last[1]);

				// Pull the winning positions for the Hots, Warms, Colds for mext draw
				$strpositions = $hwc_history['position'];
				$heat_position = explode("|", $strpositions); // Split into arrays of heat_position, 0, 1, 2
				$hotpos = explode(">", $heat_position[0]);	 	// Hots
				$warmpos = explode(">", $heat_position[1]);	 	// Warms
				$coldpos = explode(">", $heat_position[2]); 	// Colds
				$hot_hits = explode(",", $hotpos[1]);
				$warm_hits = explode(",", $warmpos[1]);
				$cold_hits = explode(",", $coldpos[1]);
				// Iterate Hots Win Position for last draw
				foreach($hot_hits_last as $hots_pos)
				{
					$n = strstr($hots_pos, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($hots_pos, '='), 1); // Strip off to the left of the equal sign count
					$this->data['lottery']->hots_pos_last[$n.'h'] = $c; 
				}
				// Iterate Hots Win Position for next draw
				foreach($hot_hits as $hots_pos)
				{
					$n = strstr($hots_pos, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($hots_pos, '='), 1); // Strip off to the left of the equal sign count
					$this->data['lottery']->hots_pos[$n.'h'] = $c; 
				}
				// Interate Warms Win Positions for last draw
				foreach($warm_hits_last as $warm_pos)
				{
					$n = strstr($warm_pos, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($warm_pos, '='), 1); // Strip off to the left of the equal sign count
					$this->data['lottery']->warms_pos_last[$n.'w'] = $c; 
				}
				// Interate Warms Win Positions	for next draw
				foreach($warm_hits as $warm_pos)
				{
					$n = strstr($warm_pos, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($warm_pos, '='), 1); // Strip off to the left of the equal sign count
					$this->data['lottery']->warms_pos[$n.'w'] = $c; 
				}
				// Iterate Colds Win Positions for last draw
				foreach($cold_hits_last as $cold_pos)
				{
					$n = strstr($cold_pos, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($cold_pos, '='), 1); // Strip off to the left of the equal sign count
					$this->data['lottery']->colds_pos_last[$n.'c'] = $c; 
				}
				// Iterate Colds Win Positions for next draw
				foreach($cold_hits as $cold_pos)
				{
					$n = strstr($cold_pos, '=', TRUE); // Strip off the ball drawn to the right of the equal sign
					$c = substr(strstr($cold_pos, '='), 1); // Strip off to the left of the equal sign count
					$this->data['lottery']->colds_pos[$n.'c'] = $c; 
				}
				// Parse the independent / duplicate extra ball positions (E section), concatenated at the end of the position strings
				if($dup)
				{
					$min_extra = (!empty($this->data['lottery']->minimum_extra_ball) ? intval($this->data['lottery']->minimum_extra_ball) : 1);
					$this->data['lottery']->min_extra = $min_extra; // Used by the view to highlight the last drawn extra position
					// Extra positions from the last draw (position_last)
					if(isset($heat_position_last[3]))
					{
						$extrapos_last = explode(">", $heat_position_last[3]); 	// Extra
						if(isset($extrapos_last[1]))
						{
							$extra_hits_last = explode(",", $extrapos_last[1]);
							foreach($extra_hits_last as $extra_pos)
							{
								$n = strstr($extra_pos, '=', TRUE); // Strip off the count to the right of the equal sign
								$c = substr(strstr($extra_pos, '='), 1); // Strip off the position to the left of the equal sign
								if($n!==FALSE&&$n!=='') $this->data['lottery']->extra_pos_last[$n] = $c;
							}
						}
					}
					// Extra positions for the next draw (position)
					if(isset($heat_position[3]))
					{
						$extrapos = explode(">", $heat_position[3]); 	// Extra
						if(isset($extrapos[1]))
						{
							$extra_hits = explode(",", $extrapos[1]);
							foreach($extra_hits as $extra_pos)
							{
								$n = strstr($extra_pos, '=', TRUE); // Strip off the count to the right of the equal sign
								$c = substr(strstr($extra_pos, '='), 1); // Strip off the position to the left of the equal sign
								if($n!==FALSE&&$n!=='') $this->data['lottery']->extra_pos[$n] = $c;
							}
						}
					}
				}
			}
			else
			{
				$this->session->set_flashdata('message', 'There is a problem with the H (Hots) - W (Warms) - C (Colds) over the last '.$range.' Draws.');
				redirect('admin/history');
			}
		}
		else
		{
			$this->session->set_flashdata('message', 'There is an No Hots, Warms, Colds Profile.  Calculate the H-W-C at the Lottery Profile Statistics, Recalc Checkbox.');
			redirect('admin/history');
		}
		if ($this->session->flashdata('message')) $this->data['message'] = $this->session->flashdata('message');
		else $this->data['message'] = '';
		//Don't forget to include the last drawn h-w-c
		// Derive the H-W-C triple from the SAME asterisk-marked hots_last/warms_last/colds_last
		// entries used to paint the red backgrounds (not the separately stored h_w_c_last_1 /
		// per-draw h_w_c column), so the badge always agrees with what's highlighted below.
		// Exclude the extra/bonus ball match (shown in blue, not red) from the counts.
		// Independent / duplicate extra ball lotteries never merge the extra into the main match list,
		// so a main ball sharing the extra's number is a genuine main hit and must be counted.
		$_last_extra = (!$dup && isset($this->data['lottery']->last_drawn['extra'])) ? intval($this->data['lottery']->last_drawn['extra']) : 0;
		$_count_starred = function($arr) use ($_last_extra) {
			$n = 0;
			foreach ($arr as $ball => $count) {
				if (substr($ball, -1) === '*' && intval(rtrim($ball, '*')) !== $_last_extra) $n++;
			}
			return $n;
		};
		$this->data['lottery']->hwc = array(
			$_count_starred($this->data['lottery']->hots_last),
			$_count_starred($this->data['lottery']->warms_last),
			$_count_starred($this->data['lottery']->colds_last)
		);
		
		// For display purposes, always show the extra ball if the lottery has one
		// The $draw array (used for H-W-C matching/asterisks) respects extra_included setting
		// The $complete_draw array (used for visual display) always includes extra if lottery has one
		$complete_draw = $this->history_m->onlydrawn($this->data['lottery']->last_drawn, $this->data['lottery']->extra_ball, $dup);
		$this->data['lottery']->draw = $complete_draw;
		$this->data['lottery']->positions = $positions;
		$this->data['lottery']->positions_last = $positions_last;
		unset($draw);
		unset($positions);
		unset($positions_last);
		// Get H-W-C winners data for the Winners tab
		$hwc_stats = $this->statistics_m->get_hwc_stats($id);
		
		if(!empty($hwc_stats) && !empty($hwc_stats['wins'])) {
			$h_w_c_range = isset($hwc_stats['h_w_c_range']) ? $hwc_stats['h_w_c_range'] : '';
			$this->data['hwc_winners'] = $this->parse_hwc_winners($hwc_stats['wins'], $id, $h_w_c_range);
			
				// Pass H-W-C Last 10 and Last 100 data to the view
			$this->data['h_w_c_last_10'] = isset($hwc_stats['h_w_c_last_10']) ? $hwc_stats['h_w_c_last_10'] : '';
			$this->data['h_w_c_range'] = $h_w_c_range;
		} else {
			$this->data['hwc_winners'] = array();
			$this->data['h_w_c_last_10'] = '';
			$this->data['h_w_c_range'] = '';
		}
		// Pass lottery draws count and range for labelling
		$this->data['hwc_balls_drawn'] = $drawn;
		$this->data['hwc_range'] = isset($h_w_c['range']) ? $h_w_c['range'] : 100;
		
		// Self-heal: win-tracking normally runs at import time, but if it ever falls behind
		// (e.g. lastdate predates the actual last draw), check it here too. Idempotent — guarded
		// internally by comparing lastdate to the latest draw, so safe to call on every page view.
		if (!empty($h_w_c['hwc_predictions'])) {
			$this->statistics_m->check_and_update_hwc_wins($id, $h_w_c['hwc_predictions']);
		}
		
		// Fetch H-W-C win statistics DIRECTLY from database (bypass cache to ensure fresh data)
		$hwc_win_query = $this->db->where('lottery_id', $id)->limit(1)->get('lottery_h_w_c');
		$hwc_win_data = $hwc_win_query->row_array();
		
		// DEBUG: Log the raw database query result
		log_message('error', "H-W-C Win Data for lottery_id=$id: " . print_r($hwc_win_data, true));
		
		$hwc_win_stats = array(
			'startdate' => isset($hwc_win_data['startdate']) ? $hwc_win_data['startdate'] : null,
			'lastdate' => isset($hwc_win_data['lastdate']) ? $hwc_win_data['lastdate'] : null,
			'extra' => isset($hwc_win_data['extra']) ? intval($hwc_win_data['extra']) : 0,
			'1_win' => isset($hwc_win_data['1_win']) ? intval($hwc_win_data['1_win']) : 0,
			'1_win_extra' => isset($hwc_win_data['1_win_extra']) ? intval($hwc_win_data['1_win_extra']) : 0,
			'2_win' => isset($hwc_win_data['2_win']) ? intval($hwc_win_data['2_win']) : 0,
			'2_win_extra' => isset($hwc_win_data['2_win_extra']) ? intval($hwc_win_data['2_win_extra']) : 0,
			'3_win' => isset($hwc_win_data['3_win']) ? intval($hwc_win_data['3_win']) : 0,
			'3_win_extra' => isset($hwc_win_data['3_win_extra']) ? intval($hwc_win_data['3_win_extra']) : 0,
			'4_win' => isset($hwc_win_data['4_win']) ? intval($hwc_win_data['4_win']) : 0,
			'4_win_extra' => isset($hwc_win_data['4_win_extra']) ? intval($hwc_win_data['4_win_extra']) : 0,
			'5_win' => isset($hwc_win_data['5_win']) ? intval($hwc_win_data['5_win']) : 0,
			'5_win_extra' => isset($hwc_win_data['5_win_extra']) ? intval($hwc_win_data['5_win_extra']) : 0,
			'6_win' => isset($hwc_win_data['6_win']) ? intval($hwc_win_data['6_win']) : 0,
			'6_win_extra' => isset($hwc_win_data['6_win_extra']) ? intval($hwc_win_data['6_win_extra']) : 0,
			'7_win' => isset($hwc_win_data['7_win']) ? intval($hwc_win_data['7_win']) : 0,
			'7_win_extra' => isset($hwc_win_data['7_win_extra']) ? intval($hwc_win_data['7_win_extra']) : 0,
			'8_win' => isset($hwc_win_data['8_win']) ? intval($hwc_win_data['8_win']) : 0,
			'8_win_extra' => isset($hwc_win_data['8_win_extra']) ? intval($hwc_win_data['8_win_extra']) : 0,
			'9_win' => isset($hwc_win_data['9_win']) ? intval($hwc_win_data['9_win']) : 0,
			'9_win_extra' => isset($hwc_win_data['9_win_extra']) ? intval($hwc_win_data['9_win_extra']) : 0,
			'total_winners' => isset($hwc_win_data['total_winners']) ? intval($hwc_win_data['total_winners']) : 0
		);
		$this->data['hwc_win_stats'] = $hwc_win_stats;
		
		// Load the view
		$this->data['current'] = $this->uri->segment(2); // Sets the Statistics menu
		$this->session->set_userdata('uri', 'admin/'.$this->data['current']);
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);	// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);	// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	 
		// Pass H-W-C previous predictions for "Winners from Previous Draw" display
		$this->data['prev_hwc_predictions'] = isset($h_w_c['prev_h_w_c_predictions']) ? $h_w_c['prev_h_w_c_predictions'] : '';
		// Extra ball predictions snapshot for independent / duplicate extra ball lotteries
		$this->data['prev_hwc_extra_predictions'] = isset($h_w_c['prev_hwc_extra_predictions']) ? $h_w_c['prev_hwc_extra_predictions'] : '';
		$this->data['extra_hits'] = isset($h_w_c['extra_hits']) ? (int) $h_w_c['extra_hits'] : 0;
		$this->data['extra_checked'] = isset($h_w_c['extra_checked']) ? (int) $h_w_c['extra_checked'] : 0;
		$this->data['hwc_option']  = isset($h_w_c['hwc_option'])  ? (int)$h_w_c['hwc_option']  : 1;
		$this->data['hwc_select']  = isset($h_w_c['hwc_select'])  ? (int)$h_w_c['hwc_select']  : 1;
		$this->data['h_w_c_group'] = $this->predictions_m->get_h_w_c_range_with_rank($id);

		$this->data['subview'] = 'admin/dashboard/history/h_w_c';
		$this->data['history'] = $this;										// Access the methods in the view
		$this->load->view('admin/_layout_main', $this->data);
	}

/**
	 * View the follower numbers after the current draw. Default is set at 100 draws.
	 * 
	 * @param		$id		current id of Lottery related to the draw database of the lottery	
	 * @return      none
	 */
	public function followers($id)
	{
		$this->data['message'] = '';	// Defaulted to No Error Messages
		$this->data['lottery'] = $this->lotteries_m->get($id);
		// Retrieve the lottery table name for the database
		$tbl_name = $this->lotteries_m->lotto_table_convert($this->data['lottery']->lottery_name);
		
		// Check draw count for minimum range requirement
		$draw_count = $this->lotteries_m->count_draws_db($this->data['lottery']->lottery_name);
		if ($draw_count === FALSE) $draw_count = 0;
		
		// Get prediction_min_range (default to 100 if not set)
		$prediction_min_range = isset($this->data['lottery']->prediction_min_range) && $this->data['lottery']->prediction_min_range > 0 
			? intval($this->data['lottery']->prediction_min_range) 
			: 100;
		
		// Calculate required draws based on prediction range
		$required_draws = $prediction_min_range * 2;
		
		// Check if minimum draw requirement is met
		if ($draw_count < $required_draws) {
			$this->session->set_flashdata('message', 'The minimum of ' . $required_draws . ' draws has NOT BEEN MET for Followers calculations. Please add more draw data to this lottery.');
			redirect('admin/history');
		}
		
		// Check if followers data has been calculated
		$followers_check = $this->statistics_m->followers_exists($id);
		if (is_null($followers_check) || empty($followers_check['lottery_followers'])) {
			$this->session->set_flashdata('message', 'Followers data needs to be calculated. Please go to Statistics page and check the ReCalc checkbox for this lottery.');
			redirect('admin/history');
		}
		
		$drawn = $this->data['lottery']->balls_drawn;		// Get the number of balls drawn for this lottory, Pick 5, Pick 6, Pick 7, etc.
		$last_drawn = $this->lotteries_m->last_draw_db($tbl_name);
		$ld = $last_drawn->draw_date;				// Return last draw date
		$day = $this->lotteries_m->return_day($ld);	// Returns the day of draw, Saturday, Sunday, etc.
		$this->data['lottery']->next_draw_date = $this->lotteries_m->next_date($this->data['lottery'], $day, $ld);
		// Check to see if the actual table exists in the db?
		if (!$this->lotteries_m->lotto_table_exists($tbl_name))
		{
			$this->session->set_flashdata('message', 'There is an INTERNAL error with this lottery. '.$tbl_name.' Does not exist. Create the Lottery Database now.');
			redirect('admin/statistics');
		}
		$this->data['lottery']->last_drawn = (array) $this->lotteries_m->last_draw_db($tbl_name);	// Retrieve the last drawn numbers and draw date
		// 1. Check for a record for the current lottery in the followers table
		$p_group = $this->statistics_m->prize_group_profile($id); // Prize Group Profile Only
		$p_group = $this->statistics_m->prizes_only($p_group,$this->data['lottery']->extra_ball);
		
		// Store the valid prize categories for filtering display
		$this->data['lottery']->valid_prize_categories = array_keys($p_group);
		
		$followers = $this->statistics_m->followers_exists($id);		// Existing follower row 
		if(!is_null($followers))
		{
			$range = $followers['range'];
			// 2. Extract the details of follower with exctra included and / or extra draws 
			$this->data['lottery']->extra_included = isset($followers['extra_included']) ? $followers['extra_included'] : 1;
			$this->data['lottery']->extra_draws = isset($followers['extra_draws']) ? $followers['extra_draws'] : 0;
			// 3. Create the structure for the last draw and the current wins for each number drawn
			$this->data['lottery']->last_drawn = $this->history_m->last_draw_prizegroup($this->data['lottery']->last_drawn, $drawn, $this->data['lottery']->extra_ball, $p_group); 
			
			// Check if this is an independent extra ball lottery and if enhanced wins data exists
			if ($this->data['lottery']->duplicate_extra_ball) {
				$enhanced_wins = $this->get_enhanced_follower_wins($id, $range);
				if ($enhanced_wins) {
					// Check if data exists - don't overwrite existing calculations
					if ($enhanced_wins && !empty($enhanced_wins->wins)) {
						// Use existing wins data regardless of format
						$this->data['lottery']->enhanced_wins = true;  // Boolean flag for view
						$this->data['lottery']->enhanced_wins_data = $enhanced_wins;  // Actual data
						
						// Parse wins data (handle both old and new formats)
						if (strpos($enhanced_wins->wins, '#') !== false) {
							// New format with # separator
							$this->data['lottery']->parsed_wins = $this->statistics_m->parse_wins_string_with_separator($enhanced_wins->wins);
						} else {
							// Old format without # separator  
							$this->data['lottery']->parsed_wins = $this->statistics_m->parse_wins_string_with_separator_OLD($enhanced_wins->wins, $this->data['lottery']->maximum_ball, $this->data['lottery']->maximum_extra_ball, $id);
						}
						
						$this->data['lottery']->parsed_positions = $this->parse_positions_string_enhanced($enhanced_wins->positions, $id);
						
						// Add dupextra position data for independent extra ball lotteries
						if ($this->data['lottery']->duplicate_extra_ball == 1 && !empty($enhanced_wins->dupextra_wins)) {
							$dupextra_position_data = $this->parse_dupextra_position_data($enhanced_wins->dupextra_wins);
							
							// Add position 6 (extra ball position) to parsed_positions for point ranking calculation
							$extra_position_index = $this->data['lottery']->balls_drawn + 1; // Position 6 for 5+1 lottery
							if (isset($dupextra_position_data['position_' . $extra_position_index])) {
								$this->data['lottery']->parsed_positions['position_' . $extra_position_index] = $dupextra_position_data['position_' . $extra_position_index];
							}
						}
						
						// Set data with the names the view expects
						$this->data['lottery']->enhanced_parsed_wins = $this->data['lottery']->parsed_wins;
						$this->data['lottery']->enhanced_parsed_positions = $this->data['lottery']->parsed_positions;
						
						// Parse dupextra_wins data for independent extra ball lotteries BEFORE calculating point rankings
						if (!empty($enhanced_wins->dupextra_wins)) {
							$this->data['lottery']->parsed_dupextra_wins = $this->parse_dupextra_wins_string($enhanced_wins->dupextra_wins, $this->data['lottery']->valid_prize_categories);
						}
						
						// Merge dupextra data into parsed_wins for point ranking calculation
						$merged_wins = $this->data['lottery']->parsed_wins;
						if (!empty($this->data['lottery']->parsed_dupextra_wins) && isset($this->data['lottery']->last_drawn['extra'])) {
							// Only include the specific extra ball that was actually drawn
							$drawn_extra_ball = $this->data['lottery']->last_drawn['extra'];
							$extra_key = 'extra_' . $drawn_extra_ball;
							
							if (isset($this->data['lottery']->parsed_dupextra_wins[$extra_key])) {
								// Add the drawn extra ball's wins using the actual ball number as the key
								$merged_wins[$drawn_extra_ball] = $this->data['lottery']->parsed_dupextra_wins[$extra_key];
							}
						}
						
						// Calculate point rankings including dupextra data
						$this->data['lottery']->enhanced_point_rankings = $this->calculate_point_rankings(
							$merged_wins, 
							$this->data['lottery']->parsed_positions, 
							$this->data['lottery']->valid_prize_categories
						);
						
						// Convert parsed position data to last_drawn position fields for view compatibility
						$this->convert_parsed_positions_to_last_drawn($this->data['lottery']->parsed_positions);
						
						// Get the actual drawn ball numbers for enhanced display
						$last_draw_data = $this->statistics_m->db_row($tbl_name, 0);
						if ($last_draw_data) {
							// Set actual drawn ball numbers
							for ($i = 1; $i <= $this->data['lottery']->balls_drawn; $i++) {
								$ball_field = 'ball' . $i;
								if (isset($last_draw_data->$ball_field)) {
									$this->data['lottery']->last_drawn[$ball_field] = $last_draw_data->$ball_field;
								}
							}
							// Set extra ball if it exists
							if ($this->data['lottery']->extra_included && isset($last_draw_data->extra)) {
								$this->data['lottery']->last_drawn['extra'] = $last_draw_data->extra;
							}
						}
					} else {
						// Still no data, fall back to regular display
						$this->data['lottery']->enhanced_wins = false;
						$this->setup_regular_follower_display($followers, $drawn, $p_group);
					}
				} else {
					// No enhanced data exists, try to generate it on-demand
					
					// Try to generate enhanced data for this lottery
					$tbl_name = $this->lotteries_m->lotto_table_convert($this->data['lottery']->lottery_name);
					
					try {
						// Use the enhanced follower calculation methods we fixed earlier
						$enhanced_ball_wins = $this->statistics_m->calculate_independent_extra_follower_wins_OLD($tbl_name, $id, $range);
						$enhanced_position_wins = $this->statistics_m->calculate_independent_extra_follower_positions_OLD($tbl_name, $id, $range);
						
						if (!empty($enhanced_ball_wins) && !empty($enhanced_position_wins)) {
							// Convert to the format expected by the view
							$this->data['lottery']->enhanced_wins = true;
							$this->data['lottery']->parsed_wins = $enhanced_ball_wins;
							$this->data['lottery']->parsed_positions = $enhanced_position_wins;
							
							// Add dupextra position data for independent extra ball lotteries
							if ($this->data['lottery']->duplicate_extra_ball == 1 && !empty($this->data['followers']['dupextra_wins'])) {
								$dupextra_position_data = $this->parse_dupextra_position_data($this->data['followers']['dupextra_wins']);
								
								// Add position 6 (extra ball position) to parsed_positions for point ranking calculation
								$extra_position_index = $this->data['lottery']->balls_drawn + 1; // Position 6 for 5+1 lottery
								if (isset($dupextra_position_data['position_' . $extra_position_index])) {
									$this->data['lottery']->parsed_positions['position_' . $extra_position_index] = $dupextra_position_data['position_' . $extra_position_index];
								}
							}
							
							// Get the actual drawn ball numbers for enhanced display FIRST
							$last_draw_data = $this->statistics_m->db_row($tbl_name, 0);
							if ($last_draw_data) {
								// Set actual drawn ball numbers
								for ($i = 1; $i <= $this->data['lottery']->balls_drawn; $i++) {
									$ball_field = 'ball' . $i;
									if (isset($last_draw_data->$ball_field)) {
										$this->data['lottery']->last_drawn[$ball_field] = $last_draw_data->$ball_field;
									}
								}
								// Set extra ball if it exists
								if ($this->data['lottery']->extra_included && isset($last_draw_data->extra)) {
									$this->data['lottery']->last_drawn['extra'] = $last_draw_data->extra;
								}
							}
							
							// Parse and merge dupextra data for independent extra ball lotteries
							$merged_ball_wins = $enhanced_ball_wins;
							if ($this->data['lottery']->duplicate_extra_ball == 1 && !empty($this->data['followers']['dupextra_wins'])) {
								$parsed_dupextra_wins = $this->parse_dupextra_wins_string($this->data['followers']['dupextra_wins'], $this->data['lottery']->valid_prize_categories);
								
								// Use the drawn extra ball we just retrieved
								if (isset($this->data['lottery']->last_drawn['extra'])) {
									$drawn_extra_ball = $this->data['lottery']->last_drawn['extra'];
									$extra_key = 'extra_' . $drawn_extra_ball;
									
									if (isset($parsed_dupextra_wins[$extra_key])) {
										// Add the drawn extra ball's wins using the actual ball number as the key
										$merged_ball_wins[$drawn_extra_ball] = $parsed_dupextra_wins[$extra_key];
									}
								}
							}
							
							$this->data['lottery']->enhanced_point_rankings = $this->calculate_point_rankings($merged_ball_wins, $this->data['lottery']->parsed_positions, $this->data['lottery']->valid_prize_categories);
							
							// Convert parsed position data to last_drawn position fields for view compatibility
							$this->convert_parsed_positions_to_last_drawn($this->data['lottery']->parsed_positions);
						} else {
							throw new Exception("Enhanced calculation returned empty data");
						}
					} catch (Exception $e) {
						// Enhanced generation failed, fall back to regular display
						$this->data['lottery']->enhanced_wins = false;
						$this->setup_regular_follower_display($followers, $drawn, $p_group);
					}
				}
			} else {
				// Regular lottery - use standard follower display
				$this->data['lottery']->enhanced_wins = false;
				$this->setup_regular_follower_display($followers, $drawn, $p_group);
			}
		}
		else // The prize details have not been found or instantiated
		{
			$this->session->set_flashdata('message', 'There are no follower prize details. Calculate the Followers at the Lottery Profile Statistics, Recalc Checkbox.');
			redirect('admin/history');
		}
		$this->data['lottery']->last_drawn['range'] = $range;
		
		// Extract previous draw followers/nonfollowers data for display
		$this->data['prev_followers_recovery_failed'] = false;
		if ($followers && (empty($followers['prev_lottery_followers']) || empty($followers['prev_draw_id']))) {
			if ($this->statistics_m->populate_previous_followers_from_draw($id, $followers)) {
				$followers = $this->statistics_m->followers_exists($id);
			} else {
				$this->data['prev_followers_recovery_failed'] = true;
			}
		}
		$prev_followers_data = null;
		$prev_nonfollowers_data = null;
		if ($followers && isset($followers['prev_lottery_followers']) && $followers['prev_lottery_followers']) {
			$prev_followers_data = $followers['prev_lottery_followers'];
		}
		$nonfollowers = $this->statistics_m->nonfollowers_exists($id);
		// Self-heal: the prev non-followers snapshot must describe the SAME draw as the prev
		// followers snapshot. Historic same-draw re-saves could overwrite it with current-draw
		// data; rebuild it from the previous draw when the two snapshots disagree.
		if ($followers && !empty($followers['prev_draw_id'])) {
			$nf_prev_draw  = ($nonfollowers && isset($nonfollowers['prev_draw_id'])) ? (int) $nonfollowers['prev_draw_id'] : 0;
			$nf_prev_empty = (!$nonfollowers || empty($nonfollowers['prev_lottery_nonfollowers']));
			if (($nf_prev_empty || $nf_prev_draw != (int) $followers['prev_draw_id'])
				&& $this->statistics_m->populate_previous_nonfollowers_from_draw($id)) {
				$nonfollowers = $this->statistics_m->nonfollowers_exists($id);
			}
		}
		if ($nonfollowers && isset($nonfollowers['prev_lottery_nonfollowers']) && $nonfollowers['prev_lottery_nonfollowers']) {
			$prev_nonfollowers_data = $nonfollowers['prev_lottery_nonfollowers'];
		}
		$this->data['prev_followers_data'] = $prev_followers_data;
		$this->data['prev_nonfollowers_data'] = $prev_nonfollowers_data;
		
		// Pass prev_lottery_numbers for Followers Previous Predicted Winners display
		$this->data['prev_lottery_numbers'] = ($followers && isset($followers['prev_lottery_numbers'])) ? $followers['prev_lottery_numbers'] : null;
		// Extra ball predictions snapshot for independent / duplicate extra ball lotteries
		$this->data['prev_extra_numbers'] = ($followers && isset($followers['prev_extra_numbers'])) ? $followers['prev_extra_numbers'] : '';

		// Fetch the previous draw using prev_draw_id from the followers table
		$prev_draw_data = null;
		if ($followers && isset($followers['prev_draw_id']) && $followers['prev_draw_id']) {
			$prev_draw_data = $this->lotteries_m->get_draw_by_id($tbl_name, $followers['prev_draw_id']);
		}

		// Build current draw numbers array for comparison
		$current_draw_numbers = array();
		for ($b = 1; $b <= $drawn; $b++) {
			$ball_key = 'ball' . $b;
			if (isset($this->data['lottery']->last_drawn[$ball_key])) {
				$current_draw_numbers[] = $this->data['lottery']->last_drawn[$ball_key];
			}
		}
		if ($this->data['lottery']->extra_ball && !empty($this->data['lottery']->extra_included) && isset($this->data['lottery']->last_drawn['extra'])) {
			$current_draw_numbers['extra'] = $this->data['lottery']->last_drawn['extra'];
		}

		if ($prev_draw_data) {
			$prev_draw_numbers = array();
			$prev_draw_balls = array();
			for ($b = 1; $b <= $drawn; $b++) {
				$ball_key = 'ball' . $b;
				if (isset($prev_draw_data->$ball_key)) {
					$prev_draw_numbers[] = $prev_draw_data->$ball_key;
					$prev_draw_balls['ball' . $b] = $prev_draw_data->$ball_key;
				}
			}
			if ($this->data['lottery']->extra_ball && !empty($this->data['lottery']->extra_included) && isset($prev_draw_data->extra)) {
				$prev_draw_numbers['extra'] = $prev_draw_data->extra;
				$prev_draw_balls['extra'] = $prev_draw_data->extra;
			}
			$this->data['prev_draw'] = array(
				'numbers' => $prev_draw_numbers,
				'balls'   => $prev_draw_balls,
				'date'    => $prev_draw_data->draw_date,
				'exists'  => true
			);
		} else {
			$this->data['prev_draw'] = array('exists' => false);
		}
		$this->data['current_draw_numbers'] = $current_draw_numbers;

		// Self-heal: win-tracking normally runs at import time, but if it ever falls behind
		// (e.g. lastdate predates the actual last draw), check it here too. Idempotent — guarded
		// internally by comparing lastdate to the latest draw, so safe to call on every page view.
		if (!empty($followers['lottery_numbers'])) {
			$extra_preds = isset($followers['extra_numbers']) ? $followers['extra_numbers'] : null;
			$this->statistics_m->check_and_update_followers_wins($id, $followers['lottery_numbers'], $extra_preds);
		}
		
		// Fetch Followers win statistics DIRECTLY from database (bypass cache to ensure fresh data)
		$followers_win_query = $this->db->where('lottery_id', $id)->limit(1)->get('lottery_followers');
		$followers_win_data = $followers_win_query->row_array();
		
		$followers_win_stats = array(
			'startdate' => isset($followers_win_data['startdate']) ? $followers_win_data['startdate'] : null,
			'lastdate' => isset($followers_win_data['lastdate']) ? $followers_win_data['lastdate'] : null,
			'extra' => isset($followers_win_data['extra']) ? intval($followers_win_data['extra']) : 0,
			'1_win' => isset($followers_win_data['1_win']) ? intval($followers_win_data['1_win']) : 0,
			'1_win_extra' => isset($followers_win_data['1_win_extra']) ? intval($followers_win_data['1_win_extra']) : 0,
			'2_win' => isset($followers_win_data['2_win']) ? intval($followers_win_data['2_win']) : 0,
			'2_win_extra' => isset($followers_win_data['2_win_extra']) ? intval($followers_win_data['2_win_extra']) : 0,
			'3_win' => isset($followers_win_data['3_win']) ? intval($followers_win_data['3_win']) : 0,
			'3_win_extra' => isset($followers_win_data['3_win_extra']) ? intval($followers_win_data['3_win_extra']) : 0,
			'4_win' => isset($followers_win_data['4_win']) ? intval($followers_win_data['4_win']) : 0,
			'4_win_extra' => isset($followers_win_data['4_win_extra']) ? intval($followers_win_data['4_win_extra']) : 0,
			'5_win' => isset($followers_win_data['5_win']) ? intval($followers_win_data['5_win']) : 0,
			'5_win_extra' => isset($followers_win_data['5_win_extra']) ? intval($followers_win_data['5_win_extra']) : 0,
			'6_win' => isset($followers_win_data['6_win']) ? intval($followers_win_data['6_win']) : 0,
			'6_win_extra' => isset($followers_win_data['6_win_extra']) ? intval($followers_win_data['6_win_extra']) : 0,
			'7_win' => isset($followers_win_data['7_win']) ? intval($followers_win_data['7_win']) : 0,
			'7_win_extra' => isset($followers_win_data['7_win_extra']) ? intval($followers_win_data['7_win_extra']) : 0,
			'8_win' => isset($followers_win_data['8_win']) ? intval($followers_win_data['8_win']) : 0,
			'8_win_extra' => isset($followers_win_data['8_win_extra']) ? intval($followers_win_data['8_win_extra']) : 0,
			'9_win' => isset($followers_win_data['9_win']) ? intval($followers_win_data['9_win']) : 0,
			'9_win_extra' => isset($followers_win_data['9_win_extra']) ? intval($followers_win_data['9_win_extra']) : 0,
			'total_winners' => isset($followers_win_data['total_winners']) ? intval($followers_win_data['total_winners']) : 0
		);
		$this->data['followers_win_stats'] = $followers_win_stats;

		$this->data['current'] = $this->uri->segment(2); 				// Sets the Admins Menu Highlighted
		$this->session->set_userdata('uri', 'admin/'.$this->data['current'].'/followers'.($id ? '/'.$id : ''));
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);	// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);	// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	 
		$this->data['subview']  = 'admin/dashboard/history/followers';
		$this->load->view('admin/_layout_main', $this->data);
	}

	/**
	 * Get enhanced follower wins data for independent extra ball lotteries
	 */
	private function get_enhanced_follower_wins($lottery_id, $range)
	{
		return $this->db->select('wins, positions, dupextra_wins')
						->where('lottery_id', $lottery_id)
						->where('range', $range)
						->get('lottery_followers')
						->row();
	}

	/**
	 * Setup regular follower display (non-independent extra ball lotteries)
	 */
	private function setup_regular_follower_display($followers, $drawn, $p_group)
	{
		// Preserve the original ball numbers before processing
		$original_balls = array();
		for ($i = 1; $i <= $this->data['lottery']->balls_drawn; $i++) {
			if (isset($this->data['lottery']->last_drawn['ball'.$i])) {
				$original_balls['ball'.$i] = $this->data['lottery']->last_drawn['ball'.$i];
			}
		}
		if (isset($this->data['lottery']->last_drawn['extra'])) {
			$original_balls['extra'] = $this->data['lottery']->last_drawn['extra'];
		}
		
		// 4. extract the win record for each number into an array
		$follower_wins = explode(">", $followers['wins']);
		$follow_poswins = explode(">", $followers['positions']);
		// 5. Only populate the numbers with the win record that was actually drawn
		$this->data['lottery']->last_drawn = $this->history_m->last_draw_addwins($this->data['lottery']->last_drawn, $drawn, $this->data['lottery']->extra_included,$p_group,$follower_wins,$follow_poswins);
		$this->data['lottery']->last_drawn = $this->history_m->last_draw_addpoints($this->data['lottery']->last_drawn, $drawn, $this->data['lottery']->extra_included, $this->data['lottery']->duplicate_extra_ball);
		
		// Restore the original ball numbers (in case they were overwritten)
		foreach ($original_balls as $key => $value) {
			$this->data['lottery']->last_drawn[$key] = $value;
		}
	}

	/**
	 * Parse wins string into displayable format
	 */
	private function parse_wins_string($wins_string)
	{
		$parsed = array();
		$numbers = explode('<', $wins_string);
		
		foreach ($numbers as $number_data) {
			if (empty($number_data)) continue;
			
			$parts = explode('>', $number_data);
			if (count($parts) != 2) continue;
			
			$number = $parts[0];
			$wins = explode(',', $parts[1]);
			
			$parsed[$number] = $wins;
		}
		
		return $parsed;
	}

	/**
	 * Parse positions string for enhanced independent extra ball lotteries
	 */
	private function parse_positions_string_enhanced($positions_string, $lottery_id = 15)
	{
		$parsed = array();
		
		if (empty($positions_string)) {
			return $parsed;
		}
		
		// Fixed category mapping for Daily Grand (lottery 15)
		$category_names = ['extra', '1_win_extra', '2_win', '2_win_extra', '3_win', '3_win_extra', '4_win', '4_win_extra', '5_win', '5_win_extra'];
		
		// For enhanced lotteries, positions are separated by '>' like wins
		// Format: pos1_data>pos2_data>pos3_data>pos4_data>pos5_data>extra_data
		$entries = explode('>', $positions_string);
		$position_index = 1;
		// Parse each position (1 through max positions + extra)
		foreach ($entries as $entry) {
			if (empty($entry)) continue;
			
			$values = explode(',', $entry);
			
			// Map numeric indexes to category names
			$categorized_wins = array();
			foreach ($values as $cat_idx => $count) {
				if (isset($category_names[$cat_idx])) {
					$categorized_wins[$category_names[$cat_idx]] = intval($count);
				}
			}
			
			$parsed['position_' . $position_index] = $categorized_wins;
			$position_index++;
		}
		
		return $parsed;
	}

	/**
	 * Parse positions string into displayable format
	 */
	private function parse_positions_string($positions_string)
	{
		$parsed = array();
		$positions = explode('<', $positions_string);
		
		foreach ($positions as $position_data) {
			if (empty($position_data)) continue;
			
			$parts = explode('>', $position_data);
			if (count($parts) != 2) continue;
			
			$position = $parts[0];
			$wins = explode(',', $parts[1]);
			
			$parsed[$position] = $wins;
		}
		
		return $parsed;
	}

	/**
	 * Calculate point rankings based on the point system for independent extra ball lotteries
	 */
	private function calculate_point_rankings($parsed_wins, $parsed_positions, $valid_categories = null)
	{
		$ball_rankings = array();
		$position_rankings = array();
		
		// Point mapping for enhanced format with associative keys
		$category_points = array(
			'extra' => 1,
			'1_win' => 2,
			'1_win_extra' => 3,
			'2_win' => 4,
			'2_win_extra' => 5,
			'3_win' => 6,
			'3_win_extra' => 7,
			'4_win' => 8,
			'4_win_extra' => 9,
			'5_win' => 10,
			'5_win_extra' => 11,
			'6_win' => 12,
			'6_win_extra' => 13,
			'7_win' => 14,
			'7_win_extra' => 15,
			'8_win' => 16,
			'8_win_extra' => 17,
			'9_win' => 18,
			'9_win_extra' => 19
		);
		
		// Calculate points for each ball (number wins)
		foreach ($parsed_wins as $number => $wins) {
			$total_points = 0;
			
			foreach ($wins as $category => $count) {
				// Skip categories not in the valid prize categories for duplicate_extra_ball lotteries
				if ($valid_categories && !in_array($category, $valid_categories)) {
					continue;
				}
				
				if (isset($category_points[$category])) {
					$total_points += intval($count) * $category_points[$category];
				}
			}
			
			$ball_rankings[$number] = $total_points;
		}
		
		// Calculate points for each position
		foreach ($parsed_positions as $position => $position_wins) {
			$total_points = 0;
			
			// Special handling for position 6 with pre-calculated total_points
			if (isset($position_wins['total_points'])) {
				$total_points = $position_wins['total_points'];
			} else {
				// Normal calculation for other positions
				foreach ($position_wins as $category => $count) {
					// Skip categories not in the valid prize categories for duplicate_extra_ball lotteries
					if ($valid_categories && !in_array($category, $valid_categories)) {
						continue;
					}
					
					if (isset($category_points[$category])) {
						$points_for_category = intval($count) * $category_points[$category];
						$total_points += $points_for_category;
					}
				}
			}
			
			// Convert position key from 'position_6' to '6' for view compatibility
			$position_number = str_replace('position_', '', $position);
			$position_rankings[$position_number] = $total_points;
		}
		
		// Sort by points (highest first)
		arsort($ball_rankings);
		arsort($position_rankings);
		
		return array(
			'balls' => $ball_rankings,
			'positions' => $position_rankings
		);
	}

	/**
	 * View the friends of drawn numbers that most often are drawn with this number. Default is 100 draws.
	 * 
	 * @param		$id		current lottery id for the draw database	
	 * @return  	none
	 */
	public function friends($id)
	{
		$this->data['message'] = '';	// Defaulted to No Error Messages
		$this->data['lottery'] = $this->lotteries_m->get($id);
		// Retrieve the lottery table name for the database
		$tbl_name = $this->lotteries_m->lotto_table_convert($this->data['lottery']->lottery_name);
		
		// Check draw count for minimum range requirement
		$draw_count = $this->lotteries_m->count_draws_db($this->data['lottery']->lottery_name);
		if ($draw_count === FALSE) $draw_count = 0;
		
		// Get prediction_min_range (default to 100 if not set)
		$prediction_min_range = isset($this->data['lottery']->prediction_min_range) && $this->data['lottery']->prediction_min_range > 0 
			? intval($this->data['lottery']->prediction_min_range) 
			: 100;
		
		// Calculate required draws based on prediction range
		$required_draws = $prediction_min_range * 2;
		
		// Check if minimum draw requirement is met
		if ($draw_count < $required_draws) {
			$this->session->set_flashdata('message', 'The minimum of ' . $required_draws . ' draws has NOT BEEN MET for Friends calculations. Please add more draw data to this lottery.');
			redirect('admin/history');
		}
		
		// Check if friends data has been calculated
		$friends = $this->statistics_m->friends_exists($id);
		$nonfriends = $this->statistics_m->nonfriends_exists($id);
		
		if (is_null($friends) || is_null($nonfriends) || empty($friends['lottery_friends']) || empty($nonfriends['lottery_nonfriends'])) {
			$this->session->set_flashdata('message', 'Friends data needs to be calculated. Please go to Statistics page and check the ReCalc checkbox for this lottery.');
			redirect('admin/history');
		}
		
		$last_drawn = $this->lotteries_m->last_draw_db($tbl_name);
		$ld = $last_drawn->draw_date;				// Return last draw date
		$day = $this->lotteries_m->return_day($ld);	// Returns the day of draw, Saturday, Sunday, etc.
		$this->data['lottery']->next_draw_date = $this->lotteries_m->next_date($this->data['lottery'], $day, $ld);
		// Check to see if the actual table exists in the db?
		if (!$this->lotteries_m->lotto_table_exists($tbl_name))
		{
			$this->session->set_flashdata('message', 'There are no friendship prize details. Calculate the Friends at the Lottery Profile Statistics, Recalc Checkbox');
			redirect('admin/history');
		}
		$this->data['lottery']->last_drawn = (array) $this->lotteries_m->last_draw_db($tbl_name);	// Retrieve the last drawn numbers and draw date

		if(!is_null($friends)&&(!is_null($nonfriends)))
		{
			$this->data['lottery']->extra_included = $friends['extra_included'];
			$this->data['lottery']->extra_draws = $friends['extra_draws'];
			$range = $friends['range'];
			// 4. Extract the friends string into the array counter parts
			$next_draw = explode(",", $friends['lottery_friends']); // DB or ??
			$nonfriends_draw = explode("|", $nonfriends['lottery_nonfriends']); // DB
			$b = 1;
			foreach($next_draw as $all_balls)
			{
				$n = strstr($all_balls, '>', TRUE); // Strip off each number
				$d = substr($all_balls, strpos($all_balls, "|") + 1);
				$tm = strstr($all_balls, '|', TRUE);
				$c = substr($tm, strpos($tm, ">") + 1);    // Strip off the count
				$this->data['lottery']->friend['ball'.$b] = $n; 
				$this->data['lottery']->friend['count'.$b] = $c;
				$this->data['lottery']->friend['date'.$b] = $d;
				$this->data['lottery']->nonfriends['ball'.$b] = $nonfriends_draw[$b-1];  // Array is zero based
				$b++;
			}
			// Friendship Occurrences + Friendship Directions tables use the CURRENT post-recalc
			// wins data — the same source as the tab panels — so clicking ball N and reading
			// the table always agree.
			if (!empty($friends['wins'])) {
				$cur = explode("|", $friends['wins']);
				$cur_dir = explode(",", $cur[0]);
				$this->data['lottery']->friend['nofriends'] = $cur_dir[0];
				$this->data['lottery']->friend['1-way']     = $cur_dir[1];
				$this->data['lottery']->friend['2-way']     = $cur_dir[2];
				if (isset($cur[1])) {
					$cur_ball_dirs = explode(',', $cur[1]);
					foreach ($cur_ball_dirs as $idx => $dir) {
						$this->data['lottery']->friend['ball_dir'.($idx+1)] = $dir;
					}
				}
			} else {
				$this->session->set_flashdata('message', 'There is no win information associated with this lottery. Select Lottery Profile Statistics in dropdown, Recalc Checkbox');
				redirect('admin/history');
			}
			// Previous Draw Friends panel uses prev_wins (pre-draw state), keyed by
			// prev_draw_id.  Recomputed automatically whenever the last draw changes.
			$current_draw_id = (int)$this->data['lottery']->last_drawn['id'];
			$cached_draw_id  = (isset($friends['prev_draw_id']) && $friends['prev_draw_id'] !== null)
			                   ? (int)$friends['prev_draw_id'] : -1;
			if (!empty($friends['prev_wins']) && $cached_draw_id === $current_draw_id) {
				$wins_source = $friends['prev_wins'];
			} else {
				$wins_source = $this->statistics_m->friends_prev_snapshot($id, $friends, $this->data['lottery'], $tbl_name);
				if (empty($wins_source)) {
					$wins_source = $friends['wins']; // Fallback: not enough draws for prev computation
				}
			}
			if (isset($wins_source) && !empty($wins_source)) {
				$wins = explode("|", $wins_source);
				if (isset($wins[1])) {
					$ball_friend = explode(',', $wins[1]);
					foreach ($ball_friend as $friend => $direct) {
						$this->data['lottery']->friend['ball_friend'.($friend+1)] = $direct;
					}
				}
			}
		}
		else
		{
			$this->session->set_flashdata('message', 'There is an INTERNAL error with this lottery. '.$tbl_name.' Does not exist. Create the Lottery Database now.');
			redirect('admin/history');
		}
		$this->data['lottery']->last_drawn['range'] = $range;
		$this->data['current'] = $this->uri->segment(2); // Sets the Admins Menu Highlighted
		$this->session->set_userdata('uri', 'admin/'.$this->data['current'].'/friends'.($id ? '/'.$id : ''));
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);	// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);	// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	 
		$this->data['subview']  = 'admin/dashboard/history/friends';
		$this->load->view('admin/_layout_main', $this->data);
	}

	/**
	 * At a Glance Icon 
	 * 
	 * @param 	   	string	$uri	uri admin address of the history page	
	 * @return      none
	 */
	public function btn_glance($uri) 
	{
		return anchor($uri, '<i class="fa fa-eye-slash fa-2x" aria-hidden="true">', array('title' => 'View the latest winning opportunities for this lottery with the at a glance option'));
	}

	/**
	 * View the Results of the Hot Warm Cold Numbers as it applies to the H-W-C
	 * 
	 * @param       string	$uri	uri admin address of the statistics page
	 * @param       bool	$disabled	Whether to grey out the icon
	 * @param       int		$required_draws	Minimum draws required
	 * @param       bool	$needs_recalc	Whether recalc is needed
	 * @return      none
	 */
	public function btn_hwc($uri, $disabled = false, $required_draws = 0, $needs_recalc = false) 
	{
		if ($disabled) {
			$tooltip = "Minimum draw requirement of {$required_draws} draws not met";
			if ($needs_recalc) {
				$tooltip .= " and ReCalc is required after the draw requirement is met";
			}
			return '<span style="color: #ccc; cursor: not-allowed;" title="' . $tooltip . '"><i class="fa fa-thermometer-full fa-2x" aria-hidden="true"></i></span>';
		}
		return anchor($uri, '<i class="fa fa-thermometer-full fa-2x" aria-hidden="true">', array('title' => 'View the actual win results of H-W-C from positional values'));
	}

	/**
	 * View the results of historic wins from  Followers of the last draw
	 * 
	 * @param       string	$uri	uri admin address of the statistics page
	 * @param       bool	$disabled	Whether to grey out the icon
	 * @param       int		$required_draws	Minimum draws required
	 * @param       bool	$needs_recalc	Whether recalc is needed
	 * @return      none
	 */
	public function btn_followers($uri, $disabled = false, $required_draws = 0, $needs_recalc = false)
	{
		if ($disabled) {
			$tooltip = "Minimum draw requirement of {$required_draws} draws not met";
			if ($needs_recalc) {
				$tooltip .= " and ReCalc is required after the draw requirement is met";
			}
			return '<span style="color: #ccc; cursor: not-allowed;" title="' . $tooltip . '"><i class="fa fa-retweet fa-2x" aria-hidden="true"></i></span>';
		}
		return anchor($uri, '<i class="fa fa-retweet fa-2x" aria-hidden="true">', array('title' => 'View the actual results of follower wins'));
	}
	
	/**
	 * Display History Icon 
	 * 
	 * @param 	   	string	$uri	uri admin address of the history page	
	 * @return      none
	 */
	public function btn_history($uri) 
	{
		return anchor($uri, '<i class="fa fa-history fa-2x" aria-hidden="true">', array('title' => 'View History of Actual Wins of the lottery'));
	}
	/**
	 * Calculate the Current History or Update to the latest Draw
	 * 
	 * @param       string	$uri	uri admin address of the statistics page
	 * @param       bool	$disabled	Whether to grey out the icon
	 * @param       int		$required_draws	Minimum draws required
	 * @param       bool	$needs_recalc	Whether recalc is needed
	 * @return      none
	 */
	public function btn_friends($uri, $disabled = false, $required_draws = 0, $needs_recalc = false)
	{
		if ($disabled) {
			$tooltip = "Minimum draw requirement of {$required_draws} draws not met";
			if ($needs_recalc) {
				$tooltip .= " and ReCalc is required after the draw requirement is met";
			}
			return '<span style="color: #ccc; cursor: not-allowed;" title="' . $tooltip . '"><i class="fa fa-history fa-2x" aria-hidden="true"></i></span>';
		}
		return anchor($uri, '<i class="fa fa-history fa-2x" aria-hidden="true">', array('title' => 'Calculate the Current History or Update to the latest Draw', 'class' => 'calculate'));
	}
	/**
	 * go to a form that lists the number of combination files 
	 * Files generate combinations calls to html and php.
	 * @param       integer	$id		Lottery Identifier
	 * @return      none
	 */
	public function calculate_combo($id)
	{
		$this->data['message'] = ''; // Defaulted to No Messagesa
		$this->data['lottery'] = $this->lotteries_m->get($id);
		$this->data['lottery']->generate = $this->combination_files_m->lottery_combination_files($id); //$this->combination_files_m->all_combination_files();
		// Load the view
		$this->data['current'] = $this->uri->segment(2); // Sets the predictions menu
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);	// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);	// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	
		$this->data['predictions'] = $this;		// Access the methods in the view
		$this->data['subview'] = 'admin/dashboard/history/calculate_combo';
		$this->load->view('admin/_layout_main', $this->data);
	}
	
	/**
	 * Parse dupextra_wins string into displayable format
	 * Format: "prize1,prize2,prize3>prize1,prize2,prize3>..." where each section represents prizes for an extra ball
	 * 
	 * @param string $dupextra_wins_string The dupextra_wins string from database
	 * @param array $valid_categories Array of valid prize categories (non-NULL)
	 * @return array Parsed dupextra wins data
	 */
	private function parse_dupextra_wins_string($dupextra_wins_string, $valid_categories)
	{
		$parsed = array();
		
		if (empty($dupextra_wins_string)) {
			return $parsed;
		}
		
		// Split by '>' to get prizes for each extra ball
		$extra_ball_prizes = explode('>', $dupextra_wins_string);
		
		// Define all possible prize categories in order
		$all_categories = array('extra', '1_win', '1_win_extra', '2_win', '2_win_extra', '3_win', '3_win_extra', '4_win', '4_win_extra', '5_win', '5_win_extra', '6_win', '6_win_extra', '7_win', '7_win_extra');
		
		// Filter to only include valid (non-NULL) categories
		$prize_categories = array();
		foreach($all_categories as $category) {
			if(in_array($category, $valid_categories)) {
				$prize_categories[] = $category;
			}
		}
		
		// Process the single extra ball result - calculate_dupextra_wins now only returns data for drawn extra ball
		$extra_num = 1;
		if(isset($extra_ball_prizes[$extra_num - 1]) && !empty($extra_ball_prizes[$extra_num - 1])) {
			$prizes = explode(',', $extra_ball_prizes[$extra_num - 1]);
			
			// Get the drawn extra ball number for the key
			$drawn_extra = isset($this->data['lottery']->last_drawn['extra']) ? intval($this->data['lottery']->last_drawn['extra']) : 1;
			$parsed['extra_' . $drawn_extra] = array();
			
			foreach($prizes as $index => $count) {
				if(isset($prize_categories[$index]) && intval($count) > 0) {
					$parsed['extra_' . $drawn_extra][$prize_categories[$index]] = intval($count);
				}
			}
		}
		
		return $parsed;
	}

	/**
	 * Convert parsed position data to last_drawn position fields for view compatibility
	 * For independent extra ball lotteries, use dupextra_wins for the extra ball position
	 */
	private function convert_parsed_positions_to_last_drawn($parsed_positions)
	{
		// Convert each position's data to the format expected by the view
		for ($i = 1; $i <= $this->data['lottery']->balls_drawn; $i++) {
			if (isset($parsed_positions['position_' . $i])) {
				$this->data['lottery']->last_drawn['position' . $i . '_win'] = $parsed_positions['position_' . $i];
			}
		}
		
		// Handle extra ball position for independent extra ball lotteries
		if ($this->data['lottery']->extra_included) {
			if ($this->data['lottery']->duplicate_extra_ball == 1) {
				// Independent extra ball lottery - parse dupextra_wins for position 6 (extra ball position)
				if (!empty($this->data['followers']['dupextra_wins'])) {
					$dupextra_position_data = $this->parse_dupextra_position_data($this->data['followers']['dupextra_wins']);
					
					// Position 6 is the extra ball position, use dupextra_wins data for this position
					$extra_position_index = $this->data['lottery']->balls_drawn + 1; // Position 6 for 5+1 lottery
					if (isset($dupextra_position_data['position_' . $extra_position_index])) {
						$position_6_data = $dupextra_position_data['position_' . $extra_position_index];
						$this->data['lottery']->last_drawn['position_extra_win'] = $position_6_data;
						
						// Set the total points for position 6 (either pre-calculated or calculate from categories)
						if (isset($position_6_data['total_points'])) {
							$this->data['lottery']->last_drawn['position_extra_total'] = $position_6_data['total_points'];
						}
					}
				}
			} else {
				// Regular extra ball lottery - use regular position data
				if (isset($parsed_positions['position_extra'])) {
					$this->data['lottery']->last_drawn['position_extra_win'] = $parsed_positions['position_extra'];
				}
			}
		}
	}

	/**
	 * Parse dupextra_wins string to extract position-specific data
	 */
	private function parse_dupextra_position_data($dupextra_wins_string)
	{
		$parsed = array();
		
		if (empty($dupextra_wins_string)) {
			return $parsed;
		}
		
		// Get valid prize categories
		$p_group = $this->statistics_m->prize_group_profile($this->data['lottery']->id);
		$p_group = $this->statistics_m->prizes_only($p_group, $this->data['lottery']->extra_ball);
		$valid_categories = array_keys($p_group);
		$prize_categories = $valid_categories; // Use the category names, not the values
		
		// Split by '>' to get prizes for each position
		$position_prizes = explode('>', $dupextra_wins_string);
		
		// Point system for calculating totals
		$category_points = array(
			'extra' => 1,
			'1_win' => 2, '1_win_extra' => 3,
			'2_win' => 4, '2_win_extra' => 5,
			'3_win' => 6, '3_win_extra' => 7,
			'4_win' => 8, '4_win_extra' => 9,
			'5_win' => 10, '5_win_extra' => 11,
			'6_win' => 12, '6_win_extra' => 13,
			'7_win' => 14, '7_win_extra' => 15,
			'8_win' => 16, '8_win_extra' => 17,
			'9_win' => 18, '9_win_extra' => 19
		);
		
		foreach ($position_prizes as $position_index => $position_data) {
			if (empty($position_data)) continue;
			
			$position_num = $position_index + 1; // Position 1, 2, 3, etc.
			$prizes = explode(',', $position_data);
			
			$categorized_wins = array();
			foreach($prizes as $index => $count) {
				if(isset($prize_categories[$index]) && intval($count) > 0) {
					$categorized_wins[$prize_categories[$index]] = intval($count);
				}
			}
			
			if (!empty($categorized_wins)) {
				$parsed['position_' . $position_num] = $categorized_wins;
			}
		}
		
		// Special handling for position 6 (extra ball position)
		// Position 6 should be the SUM of all individual extra ball points (1-7)
		if ($this->data['lottery']->duplicate_extra_ball == 1) {
			$total_position_6_points = 0;
			$aggregated_categories = array(); // Aggregate category counts from all extra balls
			
			// Calculate individual points for each of the 7 positions (representing each extra ball 1-7)
			for ($position_index = 0; $position_index < 7 && $position_index < count($position_prizes); $position_index++) {
				if (isset($position_prizes[$position_index])) {
					$position_data = $position_prizes[$position_index];
					$prizes = explode(',', $position_data);
					
					$extra_ball_wins = array();
					foreach($prizes as $index => $count) {
						if(isset($prize_categories[$index]) && intval($count) > 0) {
							$extra_ball_wins[$prize_categories[$index]] = intval($count);
							
							// Aggregate category counts for position 6
							if (!isset($aggregated_categories[$prize_categories[$index]])) {
								$aggregated_categories[$prize_categories[$index]] = 0;
							}
							$aggregated_categories[$prize_categories[$index]] += intval($count);
						}
					}
					
					if (!empty($extra_ball_wins)) {
						// Calculate points for this extra ball
						$extra_ball_points = 0;
						foreach ($extra_ball_wins as $category => $count) {
							if (isset($category_points[$category])) {
								$extra_ball_points += intval($count) * $category_points[$category];
							}
						}
						
						$total_position_6_points += $extra_ball_points;
					}
				}
			}
			
			// Override position 6 with the aggregated category data and summed total
			if ($total_position_6_points > 0) {
				$aggregated_categories['total_points'] = $total_position_6_points;
				$parsed['position_6'] = $aggregated_categories;
			}
		}
		
		return $parsed;
	}
	
	/**
	 * Display H-W-C + Follower analysis: for every ball 1..max_ball, shows
	 * which H-W-C draw pattern produced the highest average follower hits
	 * in the next actual draw.  Followers are computed dynamically from the
	 * draw history (threshold >= 3, same as the existing follower system).
	 *
	 * URL: /admin/history/hwc_followers/{lottery_id}
	 *
	 * @param  int  $id  Lottery id
	 * @return void
	 */
	public function hwc_followers($id)
	{
		$this->data['message'] = '';
		$this->data['lottery'] = $this->lotteries_m->get($id);

		if (empty($this->data['lottery'])) {
			$this->session->set_flashdata('message', 'Lottery not found.');
			redirect('admin/history');
		}

		$tbl_name = $this->lotteries_m->lotto_table_convert($this->data['lottery']->lottery_name);

		if (!$this->lotteries_m->lotto_table_exists($tbl_name)) {
			$this->session->set_flashdata('message', 'There is an INTERNAL error with this lottery. ' . $tbl_name . ' Does not exist.');
			redirect('admin/history');
		}
		
		// Check draw count for minimum range requirement
		$draw_count = $this->lotteries_m->count_draws_db($this->data['lottery']->lottery_name);
		if ($draw_count === FALSE) $draw_count = 0;
		
		// Get prediction_min_range (default to 100 if not set)
		$prediction_min_range = isset($this->data['lottery']->prediction_min_range) && $this->data['lottery']->prediction_min_range > 0 
			? intval($this->data['lottery']->prediction_min_range) 
			: 100;
		
		// Calculate required draws based on prediction range
		$required_draws = $prediction_min_range * 2;
		
		// Check if minimum draw requirement is met
		if ($draw_count < $required_draws) {
			$this->session->set_flashdata('message', 'The minimum of ' . $required_draws . ' draws has NOT BEEN MET for H-W-C + Followers calculations. Please add more draw data to this lottery.');
			redirect('admin/history');
		}
		
		// Check if H-W-C data has been calculated
		$hwc_check_pre = $this->statistics_m->h_w_c_exists($id);
		if (is_null($hwc_check_pre) || empty($hwc_check_pre['hots']) || empty($hwc_check_pre['warms']) || empty($hwc_check_pre['colds']) || $hwc_check_pre['draw_id'] == 0) {
			$this->session->set_flashdata('message', 'H-W-C data needs to be calculated. Please go to Statistics page and check the ReCalc checkbox for this lottery.');
			redirect('admin/history');
		}
		
		// Check if followers data has been calculated
		$followers_check = $this->statistics_m->followers_exists($id);
		if (is_null($followers_check) || empty($followers_check['lottery_followers'])) {
			$this->session->set_flashdata('message', 'Followers data needs to be calculated. Please go to Statistics page and check the ReCalc checkbox for this lottery.');
			redirect('admin/history');
		}

		// Require H-W-C data (provides range, H/W/C counts, classification strings)
		$h_w_c = $this->statistics_m->h_w_c_exists($id);
		if (is_null($h_w_c)) {
			$this->session->set_flashdata('message', 'No H-W-C profile found. Calculate H-W-C in Statistics first.');
			redirect('admin/history');
		}

		$range = min(500, intval($h_w_c['range']));

		$last_drawn = $this->lotteries_m->last_draw_db($tbl_name);
		$ld = $last_drawn->draw_date;				// Return last draw date
		$day = $this->lotteries_m->return_day($ld);	// Returns the day of draw, Saturday, Sunday, etc.
		$this->data['lottery']->next_draw_date = $this->lotteries_m->next_date($this->data['lottery'], $day, $ld);
		$this->data['lottery']->last_drawn  = (array) $last_drawn;
		
		// Get prize group profile and set valid prize categories for filtering
		$p_group = $this->statistics_m->prize_group_profile($id);
		$p_group = $this->statistics_m->prizes_only($p_group, $this->data['lottery']->extra_ball);
		$this->data['lottery']->valid_prize_categories = array_keys($p_group);
		
		// DEBUG: Log valid prize categories
		log_message('error', "H-W-C+F valid_prize_categories for lottery_id=$id: " . print_r($this->data['lottery']->valid_prize_categories, true));
		
		$this->data['lottery']->last_drawn['range'] = $range;
		$this->data['lottery']->extra_included = $h_w_c['extra_included'];
		$this->data['lottery']->extra_draws    = $h_w_c['extra_draws'];
		$this->data['lottery']->H = $h_w_c['h_count'];
		$this->data['lottery']->W = $h_w_c['w_count'];
		$this->data['lottery']->C = $h_w_c['c_count'];

		// Run the H-W-C + follower analysis across all balls
		$_hwc_result = $this->history_m->get_hwc_follower_stats(
			$tbl_name,
			$this->data['lottery']->balls_drawn,
			$this->data['lottery']->maximum_ball,
			$h_w_c['extra_included'],
			$h_w_c['extra_draws'],
			$h_w_c['h_count'],
			$h_w_c['w_count'],
			$h_w_c['hots'],
			$h_w_c['warms'],
			$h_w_c['colds'],
			$range,
			(bool) $this->data['lottery']->duplicate_extra_ball,
			intval($this->data['lottery']->maximum_extra_ball)
		);
		$this->data['hwc_follower_results'] = $_hwc_result['main'];
		$this->data['hwc_extra_results']    = $_hwc_result['extra'];
		$this->data['is_dup_extra']         = (bool) $this->data['lottery']->duplicate_extra_ball;
		$this->data['max_extra_ball']       = intval($this->data['lottery']->maximum_extra_ball);
		$this->data['min_extra_ball']       = intval($this->data['lottery']->minimum_extra_ball);

		// Parse HWC scores (ball => score) from hots/warms/colds strings
		$hwc_scores = array();
		foreach (array($h_w_c['hots'], $h_w_c['warms'], $h_w_c['colds']) as $_str) {
			foreach (explode(',', $_str) as $_entry) {
				if (strpos($_entry, '=') !== false) {
					list($_b, $_s) = explode('=', $_entry, 2);
					$_b = intval($_b); $_s = intval($_s);
					if ($_b > 0) $hwc_scores[$_b] = $_s;
				}
			}
		}
		$this->data['hwc_scores'] = $hwc_scores;

		// Compute follower points per ball (same logic as followers view)
		// Also used to rank last-drawn balls and find the best ball
		$best_points_ball     = 0;
		$best_points_val      = 0;
		$best_points_is_extra = false;
		$ball_points          = array(); // ball_number => follower pts from last draw
		$followers_data = $this->statistics_m->followers_exists($id);
		if (!is_null($followers_data)) {
			$p_group = $this->statistics_m->prize_group_profile($id);
			$p_group = $this->statistics_m->prizes_only($p_group, $this->data['lottery']->extra_ball);
			$tmp_last = (array) $this->lotteries_m->last_draw_db($tbl_name);
			$tmp_last = $this->history_m->last_draw_prizegroup($tmp_last, $this->data['lottery']->balls_drawn, $this->data['lottery']->extra_ball, $p_group);
			$follower_wins   = explode('>', $followers_data['wins']);
			$follow_poswins  = explode('>', $followers_data['positions']);
			$tmp_last = $this->history_m->last_draw_addwins($tmp_last, $this->data['lottery']->balls_drawn, $h_w_c['extra_included'], $p_group, $follower_wins, $follow_poswins);
			$tmp_last = $this->history_m->last_draw_addpoints($tmp_last, $this->data['lottery']->balls_drawn, $h_w_c['extra_included'], 0);
			$max_balls_pts = $this->data['lottery']->balls_drawn + ($h_w_c['extra_included'] ? 1 : 0);
			for ($i = 1; $i <= $max_balls_pts; $i++) {
				$is_extra_pos = ($i > $this->data['lottery']->balls_drawn);
				$wins_arr = $is_extra_pos
					? (isset($tmp_last['extra_win'])    ? $tmp_last['extra_win']    : array())
					: (isset($tmp_last['ball'.$i.'_win']) ? $tmp_last['ball'.$i.'_win'] : array());
				$pts = 0;
				foreach ($wins_arr as $key => $value) {
					if (strpos($key, '_points') !== false) $pts += intval($value);
				}
				$ball_num = $is_extra_pos ? intval($tmp_last['extra']) : intval($tmp_last['ball'.$i]);
				$ball_points[$ball_num] = $pts;
				if ($pts > $best_points_val) {
					$best_points_val      = $pts;
					$best_points_is_extra = $is_extra_pos;
					$best_points_ball     = $ball_num;
				}
			}
		}
		$this->data['best_points_ball']     = $best_points_ball;
		$this->data['best_points_val']      = $best_points_val;
		$this->data['best_points_is_extra'] = $best_points_is_extra;
		$this->data['ball_points']          = $ball_points;

		// Build last-drawn main ball list, sorted by follower points desc
		$_last = $this->data['lottery']->last_drawn;
		$_last_drawn_balls = array();
		for ($_i = 1; $_i <= $this->data['lottery']->balls_drawn; $_i++) {
			if (!empty($_last['ball'.$_i])) $_last_drawn_balls[] = intval($_last['ball'.$_i]);
		}
		// Include extra ball in main list for non-dup-extra lotteries (same pool)
		if (!$this->data['lottery']->duplicate_extra_ball && !empty($_last['extra'])) {
			$_last_drawn_balls[] = intval($_last['extra']);
		}
		usort($_last_drawn_balls, function($a, $b) use ($ball_points) {
			$sa = isset($ball_points[$a]) ? $ball_points[$a] : 0;
			$sb = isset($ball_points[$b]) ? $ball_points[$b] : 0;
			return $sb - $sa;
		});
		$this->data['last_drawn_balls']      = $_last_drawn_balls;
		// Track the extra ball number for all lotteries — view uses it to apply grey styling
		$this->data['last_drawn_extra_ball'] = !empty($_last['extra']) ? intval($_last['extra']) : 0;

		if ($this->session->flashdata('message')) $this->data['message'] = $this->session->flashdata('message');
		else $this->data['message'] = '';

		// Load H-W-C + Followers previous predicted numbers for winner highlighting.
		// prev_lottery_numbers is encoded as: follower_type|ball_points|position_points|numbers
		$hwcf_record = $this->statistics_m->hwc_followers_exists($id);
		$_prev_raw   = ($hwcf_record && !empty($hwcf_record['prev_lottery_numbers'])) ? $hwcf_record['prev_lottery_numbers'] : '';
		if (!empty($_prev_raw) && strpos($_prev_raw, '|') !== false) {
			$_prev_parts = explode('|', $_prev_raw, 4);
			$this->data['prev_hwc_followers']         = isset($_prev_parts[3]) ? $_prev_parts[3] : '';
			$this->data['hwcf_saved_follower_type']   = isset($_prev_parts[0]) ? $_prev_parts[0] : '';
			$this->data['hwcf_saved_ball_points']     = isset($_prev_parts[1]) ? $_prev_parts[1] : '';
			$this->data['hwcf_saved_position_points'] = isset($_prev_parts[2]) ? $_prev_parts[2] : '';
		} else {
			// Legacy format: no encoded metadata, just lottery numbers
			$this->data['prev_hwc_followers']         = $_prev_raw;
			$this->data['hwcf_saved_follower_type']   = ($hwcf_record && !empty($hwcf_record['follower_type']))    ? $hwcf_record['follower_type']    : '';
			$this->data['hwcf_saved_ball_points']     = ($hwcf_record && !empty($hwcf_record['ball_points']))      ? $hwcf_record['ball_points']      : '';
			$this->data['hwcf_saved_position_points'] = ($hwcf_record && !empty($hwcf_record['position_points']))  ? $hwcf_record['position_points']  : '';
		}
		$this->data['hwcf_saved_h_w_c_group'] = ($hwcf_record && !empty($hwcf_record['h_w_c_group'])) ? $hwcf_record['h_w_c_group'] : '';
		// Extra ball predictions snapshot for independent / duplicate extra ball lotteries
		$this->data['hwcf_prev_extra_numbers'] = ($hwcf_record && isset($hwcf_record['prev_extra_numbers'])) ? $hwcf_record['prev_extra_numbers'] : '';

		// Self-heal: win-tracking normally runs at import time, but if it ever falls behind
		// (e.g. lastdate predates the actual last draw), check it here too. Idempotent — guarded
		// internally by comparing lastdate to the latest draw, so safe to call on every page view.
		if (!empty($hwcf_record['lottery_numbers'])) {
			$this->statistics_m->check_and_update_hwcf_wins($id, $hwcf_record['lottery_numbers']);
		}
		
		// Fetch H-W-C + Followers win statistics DIRECTLY from database (bypass cache to ensure fresh data)
		$hwcf_win_query = $this->db->where('lottery_id', $id)->limit(1)->get('lottery_h_w_c_followers');
		$hwcf_win_data = $hwcf_win_query->row_array();
		
		// DEBUG: Log the raw database query result
		log_message('error', "H-W-C+F Win Data for lottery_id=$id: " . print_r($hwcf_win_data, true));
		
		$hwcf_win_stats = array(
			'startdate' => isset($hwcf_win_data['startdate']) ? $hwcf_win_data['startdate'] : null,
			'lastdate' => isset($hwcf_win_data['lastdate']) ? $hwcf_win_data['lastdate'] : null,
			'extra' => isset($hwcf_win_data['extra']) ? intval($hwcf_win_data['extra']) : 0,
			'1_win' => isset($hwcf_win_data['1_win']) ? intval($hwcf_win_data['1_win']) : 0,
			'1_win_extra' => isset($hwcf_win_data['1_win_extra']) ? intval($hwcf_win_data['1_win_extra']) : 0,
			'2_win' => isset($hwcf_win_data['2_win']) ? intval($hwcf_win_data['2_win']) : 0,
			'2_win_extra' => isset($hwcf_win_data['2_win_extra']) ? intval($hwcf_win_data['2_win_extra']) : 0,
			'3_win' => isset($hwcf_win_data['3_win']) ? intval($hwcf_win_data['3_win']) : 0,
			'3_win_extra' => isset($hwcf_win_data['3_win_extra']) ? intval($hwcf_win_data['3_win_extra']) : 0,
			'4_win' => isset($hwcf_win_data['4_win']) ? intval($hwcf_win_data['4_win']) : 0,
			'4_win_extra' => isset($hwcf_win_data['4_win_extra']) ? intval($hwcf_win_data['4_win_extra']) : 0,
			'5_win' => isset($hwcf_win_data['5_win']) ? intval($hwcf_win_data['5_win']) : 0,
			'5_win_extra' => isset($hwcf_win_data['5_win_extra']) ? intval($hwcf_win_data['5_win_extra']) : 0,
			'6_win' => isset($hwcf_win_data['6_win']) ? intval($hwcf_win_data['6_win']) : 0,
			'6_win_extra' => isset($hwcf_win_data['6_win_extra']) ? intval($hwcf_win_data['6_win_extra']) : 0,
			'7_win' => isset($hwcf_win_data['7_win']) ? intval($hwcf_win_data['7_win']) : 0,
			'7_win_extra' => isset($hwcf_win_data['7_win_extra']) ? intval($hwcf_win_data['7_win_extra']) : 0,
			'8_win' => isset($hwcf_win_data['8_win']) ? intval($hwcf_win_data['8_win']) : 0,
			'8_win_extra' => isset($hwcf_win_data['8_win_extra']) ? intval($hwcf_win_data['8_win_extra']) : 0,
			'9_win' => isset($hwcf_win_data['9_win']) ? intval($hwcf_win_data['9_win']) : 0,
			'9_win_extra' => isset($hwcf_win_data['9_win_extra']) ? intval($hwcf_win_data['9_win_extra']) : 0,
			'total_winners' => isset($hwcf_win_data['total_winners']) ? intval($hwcf_win_data['total_winners']) : 0
		);
		$this->data['hwcf_win_stats'] = $hwcf_win_stats;

		$this->data['current'] = $this->uri->segment(2);
		$this->session->set_userdata('uri', 'admin/' . $this->data['current']);
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users']    = $this->maintenance_m->logged_online(0);
		$this->data['admins']   = $this->maintenance_m->logged_online(1);
		$this->data['visitors'] = $this->maintenance_m->active_visitors();
		$this->data['subview']  = 'admin/dashboard/history/hwc_followers';
		$this->data['history']  = $this;
		$this->load->view('admin/_layout_main', $this->data);
	}

	/**
	 * H-W-C + Followers analysis icon button
	 * 
	 * @param       string	$uri	uri admin address of the statistics page
	 * @param       bool	$disabled	Whether to grey out the icon
	 * @param       int		$required_draws	Minimum draws required
	 * @param       bool	$needs_recalc	Whether recalc is needed
	 * @return      none
	 */
	public function btn_hwc_followers($uri, $disabled = false, $required_draws = 0, $needs_recalc = false)
	{
		if ($disabled) {
			$tooltip = "Minimum draw requirement of {$required_draws} draws not met";
			if ($needs_recalc) {
				$tooltip .= " and ReCalc is required after the draw requirement is met";
			}
			return '<span style="color: #ccc; cursor: not-allowed;" title="' . $tooltip . '"><i class="fa fa-fire fa-2x" aria-hidden="true"></i></span>';
		}
		return anchor($uri, '<i class="fa fa-fire fa-2x" aria-hidden="true">', array('title' => 'H-W-C + Follower analysis: best H-W-C pattern per ball'));
	}

	/**
	 * View the H-W-C winners based on calculated statistics and points
	 * 
	 * @param		$id		current id of Lottery related to the draw database of the lottery	
	 * @return      none
	 */
	public function h_w_c_winners($id)
	{
		$this->data['message'] = '';	// Defaulted to No Error Messages
		$this->data['lottery'] = $this->lotteries_m->get($id);
		
		// Check if lottery exists
		if(empty($this->data['lottery'])) {
			$this->session->set_flashdata('message', 'Lottery not found.');
			redirect('admin/history');
		}
		
		// Retrieve the lottery table name for the database
		$tbl_name = $this->lotteries_m->lotto_table_convert($this->data['lottery']->lottery_name);
		$drawn = $this->data['lottery']->balls_drawn;		// Get the number of balls drawn for this lottery, Pick 5, Pick 6, Pick 7, etc.
		
		// Check to see if the actual table exists in the db?
		if (!$this->lotteries_m->lotto_table_exists($tbl_name))
		{
			$this->session->set_flashdata('message', 'There is an INTERNAL error with this lottery. '.$tbl_name.' Does not exist. Create the Lottery Database now.');
			redirect('admin/history');
		}
		
		// Get H-W-C statistics data
		$hwc_stats = $this->statistics_m->get_hwc_stats($id);
		if(empty($hwc_stats) || empty($hwc_stats['wins'])) {
			$this->session->set_flashdata('message', 'No H-W-C winner statistics found. Please recalculate H-W-C statistics first.');
			redirect('admin/history');
		}
		
		// Parse the wins string and calculate points, filtering by occurrence counts if available
		$h_w_c_range = isset($hwc_stats['h_w_c_range']) ? $hwc_stats['h_w_c_range'] : '';
		$this->data['hwc_winners'] = $this->parse_hwc_winners($hwc_stats['wins'], $id, $h_w_c_range);
		
		// Get lottery profile information for display
		$this->data['lottery']->last_drawn = (array) $this->lotteries_m->last_draw_db($tbl_name);
		$h_w_c = $this->statistics_m->h_w_c_exists($id);
		if(!is_null($h_w_c)) {
			$this->data['lottery']->last_drawn['range'] = $h_w_c['range'];
			$this->data['lottery']->extra_included = $h_w_c['extra_included'];
			$this->data['lottery']->extra_draws = $h_w_c['extra_draws'];
		}
		
		if ($this->session->flashdata('message')) $this->data['message'] = $this->session->flashdata('message');
		else $this->data['message'] = '';
		
		// Load the view
		$this->data['current'] = $this->uri->segment(2); // Sets the History menu
		$this->session->set_userdata('uri', 'admin/'.$this->data['current']);
		$this->data['maintenance'] = $this->maintenance_m->maintenance_check();
		$this->data['users'] = $this->maintenance_m->logged_online(0);	// Members
		$this->data['admins'] = $this->maintenance_m->logged_online(1);	// Admins
		$this->data['visitors'] = $this->maintenance_m->active_visitors();	// Active Visitors excluding users and admins	 
		$this->data['subview'] = 'admin/dashboard/history/h_w_c_winners';
		$this->data['history'] = $this;										// Access the methods in the view
		$this->load->view('admin/_layout_main', $this->data);
	}
	
	/**
	 * Parse H-W-C winners string and calculate points based on follower win system
	 * 
	 * @param		string	$wins_string	The encoded wins string from database
	 * @param		int		$lottery_id		Lottery ID for prize profile lookup
	 * @return		array					Array of H-W-C patterns with points sorted by points desc
	 */
	private function parse_hwc_winners($wins_string, $lottery_id, $h_w_c_range = '')
	{
		$winners = array();
		
		// Parse H-W-C occurrence counts to filter out patterns that never occurred
		$hwc_counts = array();
		if (!empty($h_w_c_range)) {
			$items = explode(',', $h_w_c_range);
			foreach ($items as $item) {
				$parts = explode('=', $item);
				if (count($parts) == 2) {
					$label = trim($parts[0]);
					$total = (int)trim($parts[1]);
					$hwc_counts[$label] = $total;
					
					// Also store without spaces for matching flexibility
					$label_no_spaces = str_replace(' ', '', $label);
					if ($label_no_spaces != $label) {
						$hwc_counts[$label_no_spaces] = $total;
					}
				}
			}
		}
		
		// Get prize profile for this lottery to determine point values
		$prize_profile = $this->statistics_m->get_lottery_prize_profile($lottery_id);
		if(empty($prize_profile)) {
			return $winners;
		}		// Define point system based on follower wins (from user documentation)
		$category_points = array(
			'extra' => 1,		// Extra/Bonus Ball Only = 1 point
			'2_win' => 4,		// 2 Balls = 4 points  
			'2_win_extra' => 5,	// 2 Balls + Extra = 5 points
			'3_win' => 6,		// 3 Balls = 6 points
			'3_win_extra' => 7,	// 3 Balls + Extra = 7 points
			'4_win' => 8,		// 4 Balls = 8 points
			'4_win_extra' => 9,	// 4 Balls + Extra = 9 points
			'5_win' => 10,		// 5 Balls = 10 points
			'5_win_extra' => 11,// 5 Balls + Extra = 11 points
			'6_win' => 12,		// 6 Balls = 12 points
			'6_win_extra' => 13,// 6 Balls + Extra = 13 points
			'7_win' => 14,		// 7 Balls = 14 points
			'7_win_extra' => 15,// 7 Balls + Extra = 15 points
			'8_win' => 16,		// 8 Balls = 16 points
			'8_win_extra' => 17,// 8 Balls + Extra = 17 points
			'9_win' => 18,		// 9 Balls = 18 points
			'9_win_extra' => 19	// 9 Balls + Extra = 19 points
		);
		
		// Split the wins string by pipe separator
		$hwc_entries = explode('|', $wins_string);
		
		foreach($hwc_entries as $entry_index => $entry) {
			if(empty($entry)) continue;
			
			// Split H-W-C pattern from win counts
			$parts = explode('=', $entry);
			if(count($parts) != 2) {
				continue;
			}
			
			$hwc_pattern = $parts[0];  // e.g., "4-1-1"
			$win_counts = $parts[1];   // e.g., "3,1,5,2,0,2,0"
			
			// Parse win counts into array
			$counts = explode(',', $win_counts);
			
			// Get enabled prize categories for this lottery
			$enabled_categories = array();
			$category_index = 0;
			
			// Build enabled categories array based on prize profile
			foreach($prize_profile as $category => $enabled) {
				if($enabled && $category != 'lottery_id' && $category != 'id') {
					$enabled_categories[$category_index] = $category;
					$category_index++;
				}
			}
			
			// Calculate total points for this H-W-C pattern
			$total_points = 0;
			$win_breakdown = array();
			
			foreach($counts as $index => $count) {
				$count = intval($count);
				if($count > 0 && isset($enabled_categories[$index])) {
					$category = $enabled_categories[$index];
					if(isset($category_points[$category])) {
						$points = $count * $category_points[$category];
						$total_points += $points;
						$win_breakdown[$category] = $count;
					}
				}
			}
			
			// Get occurrence count for display (try multiple formats for matching)
			$pattern_count = 0;
			if (isset($hwc_counts[$hwc_pattern])) {
				$pattern_count = $hwc_counts[$hwc_pattern];
			} else {
				// Try alternative formats (with spaces, without spaces)
				$pattern_with_spaces = str_replace('-', ' - ', $hwc_pattern);
				$pattern_no_spaces = str_replace('-', '', $hwc_pattern);
				
				if (isset($hwc_counts[$pattern_with_spaces])) {
					$pattern_count = $hwc_counts[$pattern_with_spaces];
				} elseif (isset($hwc_counts[$pattern_no_spaces])) {
					$pattern_count = $hwc_counts[$pattern_no_spaces];
				}
			}
			
			// Show all patterns that occurred at least once in the range
			// This includes patterns with 0 wins for complete analysis
			if ($pattern_count > 0) {
				$winners[] = array(
					'hwc_pattern' => $hwc_pattern,
					'total_points' => $total_points,
					'win_breakdown' => $win_breakdown,
					'enabled_categories' => $enabled_categories,
					'occurrence_count' => $pattern_count
				);
			}
		}
		
		// Sort by total points descending
		usort($winners, function($a, $b) {
			return $b['total_points'] - $a['total_points'];
		});
		
		return $winners;
	}
	
	/**
	 * Reset H-W-C win statistics
	 * 
	 * @return JSON response
	 */
	public function reset_hwc_win_stats()
	{
		header('Content-Type: application/json');
		
		$lottery_id = $this->input->post('lottery_id');
		
		if(!$lottery_id) {
			echo json_encode(array('success' => false, 'message' => 'Invalid lottery ID'));
			return;
		}
		
		try {
			// Get next draw date
			$lottery = $this->lotteries_m->get($lottery_id);
			if(!$lottery) {
				echo json_encode(array('success' => false, 'message' => 'Lottery not found'));
				return;
			}
			
			$tbl_name = $this->lotteries_m->lotto_table_convert($lottery->lottery_name);
			$last_drawn = $this->lotteries_m->last_draw_db($tbl_name);
			$ld = $last_drawn->draw_date;
			$day = $this->lotteries_m->return_day($ld);
			$next_draw_date = $this->lotteries_m->next_date($lottery, $day, $ld);
			
			// Convert to MySQL DATE format (Y-m-d)
			$next_draw_date_sql = date('Y-m-d', strtotime($next_draw_date));
			
			// Reset all win statistics fields
			$data = array(
				'startdate' => $next_draw_date_sql,
				'lastdate' => NULL,
				'extra' => 0,
				'1_win' => 0, '1_win_extra' => 0,
				'2_win' => 0, '2_win_extra' => 0,
				'3_win' => 0, '3_win_extra' => 0,
				'4_win' => 0, '4_win_extra' => 0,
				'5_win' => 0, '5_win_extra' => 0,
				'6_win' => 0, '6_win_extra' => 0,
				'7_win' => 0, '7_win_extra' => 0,
				'8_win' => 0, '8_win_extra' => 0,
				'9_win' => 0, '9_win_extra' => 0,
				'total_winners' => 0
			);
			
			$this->db->where('lottery_id', $lottery_id);
			$result = $this->db->update('lottery_h_w_c', $data);
			
			if($result) {
				// Clear the cache for H-W-C data
				$this->statistics_m->clear_cache('h_w_c');
				$this->statistics_m->clear_cache('lottery_h_w_c');
				echo json_encode(array('success' => true, 'message' => 'H-W-C win statistics reset successfully'));
			} else {
				echo json_encode(array('success' => false, 'message' => 'Database update failed'));
			}
		} catch (Exception $e) {
			echo json_encode(array('success' => false, 'message' => 'Error: ' . $e->getMessage()));
		}
	}
	
	/**
	 * Reset Followers win statistics
	 * 
	 * @return JSON response
	 */
	public function reset_followers_win_stats()
	{
		header('Content-Type: application/json');
		
		$lottery_id = $this->input->post('lottery_id');
		
		if(!$lottery_id) {
			echo json_encode(array('success' => false, 'message' => 'Invalid lottery ID'));
			return;
		}
		
		try {
			// Get next draw date
			$lottery = $this->lotteries_m->get($lottery_id);
			if(!$lottery) {
				echo json_encode(array('success' => false, 'message' => 'Lottery not found'));
				return;
			}
			
			$tbl_name = $this->lotteries_m->lotto_table_convert($lottery->lottery_name);
			$last_drawn = $this->lotteries_m->last_draw_db($tbl_name);
			$ld = $last_drawn->draw_date;
			$day = $this->lotteries_m->return_day($ld);
			$next_draw_date = $this->lotteries_m->next_date($lottery, $day, $ld);
			
			// Convert to MySQL DATE format (Y-m-d)
			$next_draw_date_sql = date('Y-m-d', strtotime($next_draw_date));
			
			// Reset all win statistics fields
			// startdate is set to NULL and will be populated when first draw is processed
		// ALSO clear prev_* fields so they'll be repopulated on next Calculate/Recalc
		$data = array(
			'startdate' => NULL,
			'lastdate' => NULL,
			'prev_lottery_followers' => NULL,
			'prev_draw_id' => NULL,
				'2_win' => 0, '2_win_extra' => 0,
				'3_win' => 0, '3_win_extra' => 0,
				'4_win' => 0, '4_win_extra' => 0,
				'5_win' => 0, '5_win_extra' => 0,
				'6_win' => 0, '6_win_extra' => 0,
				'7_win' => 0, '7_win_extra' => 0,
				'8_win' => 0, '8_win_extra' => 0,
				'9_win' => 0, '9_win_extra' => 0,
				'total_winners' => 0
			);
			
			$this->db->where('lottery_id', $lottery_id);
			$result = $this->db->update('lottery_followers', $data);
			
			if($result) {
				// Clear the cache for Followers data
				$this->statistics_m->clear_cache('followers');
				$this->statistics_m->clear_cache('lottery_followers');
				$this->statistics_m->clear_cache('lottery_followers');
				// Clear the cache for followers data
				$this->statistics_m->clear_cache('followers');
				echo json_encode(array('success' => true, 'message' => 'Followers win statistics reset successfully'));
			} else {
				echo json_encode(array('success' => false, 'message' => 'Database update failed'));
			}
		} catch (Exception $e) {
			echo json_encode(array('success' => false, 'message' => 'Error: ' . $e->getMessage()));
		}
	}
	
	/**
	 * Reset H-W-C + Followers win statistics
	 * 
	 * @return JSON response
	 */
	public function reset_hwcf_win_stats()
	{
		header('Content-Type: application/json');
		
		$lottery_id = $this->input->post('lottery_id');
		
		if(!$lottery_id) {
			echo json_encode(array('success' => false, 'message' => 'Invalid lottery ID'));
			return;
		}
		
		try {
			// Get next draw date
			$lottery = $this->lotteries_m->get($lottery_id);
			if(!$lottery) {
				echo json_encode(array('success' => false, 'message' => 'Lottery not found'));
				return;
			}
			
			$tbl_name = $this->lotteries_m->lotto_table_convert($lottery->lottery_name);
			$last_drawn = $this->lotteries_m->last_draw_db($tbl_name);
			$ld = $last_drawn->draw_date;
			$day = $this->lotteries_m->return_day($ld);
			$next_draw_date = $this->lotteries_m->next_date($lottery, $day, $ld);
			
			// Convert to MySQL DATE format (Y-m-d)
			$next_draw_date_sql = date('Y-m-d', strtotime($next_draw_date));
			
			// Reset all win statistics fields
			// startdate is set to NULL and will be populated when first draw is processed
			$data = array(
				'startdate' => NULL,
				'lastdate' => NULL,
				'extra' => 0,
				'1_win' => 0, '1_win_extra' => 0,
				'2_win' => 0, '2_win_extra' => 0,
				'3_win' => 0, '3_win_extra' => 0,
				'4_win' => 0, '4_win_extra' => 0,
				'5_win' => 0, '5_win_extra' => 0,
				'6_win' => 0, '6_win_extra' => 0,
				'7_win' => 0, '7_win_extra' => 0,
				'8_win' => 0, '8_win_extra' => 0,
				'9_win' => 0, '9_win_extra' => 0,
				'total_winners' => 0
			);
			
			$this->db->where('lottery_id', $lottery_id);
			$result = $this->db->update('lottery_h_w_c_followers', $data);
			
			if($result) {
				// Clear the cache for H-W-C + Followers data
				$this->statistics_m->clear_cache('hwc_followers');
				$this->statistics_m->clear_cache('lottery_h_w_c_followers');
				echo json_encode(array('success' => true, 'message' => 'H-W-C + Followers win statistics reset successfully'));
			} else {
				echo json_encode(array('success' => false, 'message' => 'Database update failed'));
			}
		} catch (Exception $e) {
			echo json_encode(array('success' => false, 'message' => 'Error: ' . $e->getMessage()));
		}
	}
	
	/**
	 * Reset all win statistics (H-W-C, Followers, H-W-C+Followers) at once
	 * 
	 * @return JSON response
	 */
	public function reset_all_win_stats()
	{
		header('Content-Type: application/json');
		
		$lottery_id = $this->input->post('lottery_id');
		
		if(!$lottery_id) {
			echo json_encode(array('success' => false, 'message' => 'Invalid lottery ID'));
			return;
		}
		
		try {
			// Reset all win statistics fields for all 3 tables
			// startdate is set to NULL and will be populated when first draw is processed
			$data = array(
				'startdate' => NULL,
				'lastdate' => NULL,
				'extra' => 0,
				'1_win' => 0, '1_win_extra' => 0,
				'2_win' => 0, '2_win_extra' => 0,
				'3_win' => 0, '3_win_extra' => 0,
				'4_win' => 0, '4_win_extra' => 0,
				'5_win' => 0, '5_win_extra' => 0,
				'6_win' => 0, '6_win_extra' => 0,
				'7_win' => 0, '7_win_extra' => 0,
				'8_win' => 0, '8_win_extra' => 0,
				'9_win' => 0, '9_win_extra' => 0,
				'total_winners' => 0
			);
			
			// Reset H-W-C
			$this->db->where('lottery_id', $lottery_id);
			$result1 = $this->db->update('lottery_h_w_c', $data);
			
		// Reset Followers (with additional prev_* fields)
		$followers_data = $data;
		$followers_data['prev_lottery_followers'] = NULL;
		$followers_data['prev_draw_id'] = NULL;
		$this->db->where('lottery_id', $lottery_id);
		$result2 = $this->db->update('lottery_followers', $followers_data);
		
		// Reset H-W-C + Followers
		$this->db->where('lottery_id', $lottery_id);
		$result3 = $this->db->update('lottery_h_w_c_followers', $data);
			
			if($result1 && $result2 && $result3) {
				// Clear all caches
				$this->statistics_m->clear_cache('h_w_c');
				$this->statistics_m->clear_cache('lottery_h_w_c');
				$this->statistics_m->clear_cache('followers');
				$this->statistics_m->clear_cache('lottery_followers');
				$this->statistics_m->clear_cache('hwc_followers');
				$this->statistics_m->clear_cache('lottery_h_w_c_followers');
				
				echo json_encode(array('success' => true, 'message' => 'All win statistics (H-W-C, Followers, and H-W-C + Followers) reset successfully'));
			} else {
				echo json_encode(array('success' => false, 'message' => 'Database update failed'));
			}
		} catch (Exception $e) {
			echo json_encode(array('success' => false, 'message' => 'Error: ' . $e->getMessage()));
		}
	}
}	