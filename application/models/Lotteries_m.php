 <?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lotteries_m extends MY_Model
{
	protected $_table_name = 'lottery_profiles';
	protected $_order_by = 'id';
	
	/**
	 * Override parent get method to handle database queries
	 */
	public function get($id = NULL, $single = FALSE) {
		
		if ($id != NULL) {
			$filter = $this->_primary_filter;
			$id = $filter($id);
			$this->db->where($this->_primary_key, $id);
			$method = 'row';
		} elseif ($single == TRUE) {
			$method = 'row';
		} else {
			$method = 'result';
		}
	   
	   if (!is_array($this->db->order_by('id'))) {  // Depreciated in PHP 7.2 count($this->db->order_by('id')
	   		$this->db->order_by($this->_order_by);
	}
		return $this->db->get($this->_table_name)->$method();
	}
	
	/**
	 * Override parent save method to handle database saves
	 */
	public function save($data, $id = NULL) {
		return parent::save($data, $id);
	}
	
	public $rules = array(
        'lottery_name' => array(
            'field' => 'lottery_name',
            'label' => 'Lottery Name',
            'rules' => 'trim|required|max_length[100]|callback__unique_lotteryname|xss_clean'
		),
		'lottery_image' => array(
            'field' => 'lottery_image',
            'label' => 'Lottery Image Upload',
            'rules' => 'callback__file_check'
		),
		'balls_drawn' => array(
			'field' => 'balls_drawn', 
			'label' => 'Balls Drawn', 
			'rules' => 'required|max_length[1]|integer|greater_than_equal_to[3]|less_than_equal_to[9]'
		), 
		'minimum_ball' => array(
			'field' => 'minimum_ball', 
			'label' => 'Minimum Ball', 
			'rules' => 'required|max_length[2]|integer|greater_than[0]|less_than_equal_to[10]'
		), 
		'maximum_ball' => array(  
			'field' => 'maximum_ball', 
			'label' => 'Maximum Ball', 
			'rules' => 'required|max_length[2]|integer|greater_than[11]|less_than_equal_to[54]'
		),
		'minimum_extra_ball' => array(
			'field' => 'minimum_extra_ball', 
			'label' => 'Lowest Extra Ball', 
			'rules' => 'max_length[2]|greater_than[0]|callback__extra_ball_set|integer'
		),
		'maximum_extra_ball' => array(
			'field' => 'maximum_extra_ball', 
			'label' => 'Hightest Extra Ball', 
			'rules' => 'max_length[2]|less_than_equal_to[54]|callback__extra_ball_set|integer'
		),
		'prediction_min_range' => array(
			'field' => 'prediction_min_range', 
			'label' => 'Prediction Start Range', 
			'rules' => 'integer|in_list[25,50,100]'
		),
		'monday' => array(
			'field' => 'monday', 
			'label' => 'Monday', 
			'rules' => 'callback__require_day_of_week_set'
		),
		'tuesday' => array(
			'field' => 'tuesday', 
			'label' => 'Tuesday', 
			'rules' => 'callback__require_day_of_week_set'
		),
		'wednesday' => array(
			'field' => 'wednesday', 
			'label' => 'Wednesday', 
			'rules' => 'callback__require_day_of_week_set'
		),
		'thursday' => array(
			'field' => 'thursday', 
			'label' => 'Thursday', 
			'rules' => 'callback__require_day_of_week_set'
		),
		'friday' => array(
			'field' => 'friday', 
			'label' => 'Friday', 
			'rules' => 'callback__require_day_of_week_set'
		),
		'saturday' => array(
			'field' => 'saturday', 
			'label' => 'saturday', 
			'rules' => 'callback__require_day_of_week_set'
		),
		'sunday' => array(
			'field' => 'sunday', 
			'label' => 'sunday', 
			'rules' => 'callback__require_day_of_week_set'
		),
		'firstdate' => array(
			'field' => 'firstdate', 
			'label' => 'firstdate', 
			'rules' => 'callback__firstdate_greater_equal_lastdate'
		),
		'lastdate' => array(
			'field' => 'lastdate', 
			'label' => 'lastdate', 
			'rules' => 'callback__lastdate_less_equal_firstdate'
		)
	);
	public $prize_rules = array(
		'9_win' => array(
			'field' => '9_win', 
			'label' => '9 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'8_win_extra' => array(
			'field' => '8_win_extra', 
			'label' => '8 plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'8_win' => array(
			'field' => '8_win', 
			'label' => '8 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'7_win_extra' => array(
			'field' => '7_win_extra', 
			'label' => '7 plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'7_win' => array(
			'field' => '7_win', 
			'label' => '7 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'6_win_extra' => array(
			'field' => '6_win_extra', 
			'label' => '6 plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'6_win' => array(
			'field' => '6_win', 
			'label' => '6 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'5_win_extra' => array(
			'field' => '5_win_extra', 
			'label' => '5 plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'5_win' => array(
			'field' => '5_win', 
			'label' => '5 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'4_win_extra' => array(
			'field' => '4_win_extra', 
			'label' => '4 plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'4_win' => array(
			'field' => '4_win', 
			'label' => '4 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'3_win_extra' => array(
			'field' => '3_win_extra', 
			'label' => '3 plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'3_win' => array(
			'field' => '3_win', 
			'label' => '3 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'2_win_extra' => array(
			'field' => '2_win_extra', 
			'label' => '2 plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'2_win' => array(
			'field' => '2_win', 
			'label' => '2 Balls', 
			'rules' => 'callback__require_one_prize_set'
		),
		'1_win_extra' => array(
			'field' => '1_win_extra', 
			'label' => '1 Ball plus the Extra (Bonus)', 
			'rules' => 'callback__require_one_prize_set'
		),
		'1_win' => array(
			'field' => '1_win', 
			'label' => '1 Ball', 
			'rules' => 'callback__require_one_prize_set'
		),
		'extra' => array(
			'field' => 'extra', 
			'label' => 'Extra / Bonus Ball Only', 
			'rules' => 'callback__require_one_prize_set'
		)
	);

	public function get_new ()
	{
		$lottery = new stdClass();
		$lottery->id = NULL;
		$lottery->lottery_name = '';
		$lottery->lottery_description = '';
		$lottery->lottery_image = '';
		$lottery->lottery_country_id = NULL;
		$lottery->lottery_state_prov = NULL;
		$lottery->balls_drawn = 0;
		$lottery->minimum_ball = 0;
		$lottery->maximum_ball = 0;
		$lottery->extra_ball = 0; // 0 = False 1 = True
		$lottery->duplicate_extra = 0; // 0 = False 1 = True
		$lottery->minimum_extra_ball = 0;
		$lottery->maximum_extra_ball = 0;
		$lottery->prediction_min_range = 100; // Default to standard range
		$lottery->days = array(
			'sunday' => 0,
			'monday' => 0,
			'tuesday' => 0,
			'wednesday' => 0,
			'thursday' => 0,
			'friday' => 0,
			'saturday' => 0
		);
		$lottery->firstdate = NULL;
		$lottery->lastdate = NULL;
		$lottery->last_draw_date = '';
		$lottery->enabled = 1; // Default to enabled
		return $lottery;
	}
	
	/**
	 * Get enabled lotteries only
	 * 
	 * @param       int|null $id      Optional lottery ID
	 * @param       bool     $single  Return single row
	 * @return      mixed            Array of enabled lotteries or single lottery object
	 */
	public function get_enabled($id = NULL, $single = FALSE) {
		$this->db->where('enabled', 1);
		return $this->get($id, $single);
	}
	
	
	public function delete ($id)
	{
		
		$sql = "SELECT `lottery_name` FROM `lottery_profiles` WHERE `id`=".$id." LIMIT 1";
		$result = $this->db->query($sql);

		$row = $result->row();

		if (empty($row)) return FALSE;	// No Such Lottery, Did it ever exist?

		$lotto_table = $this->lotto_table_convert($row->lottery_name);
		if($this->lotto_table_exists($lotto_table))
		{
		// Delete Entire Database (if Exist Only)
			$this->dbforge->drop_table($lotto_table, TRUE);	// Blow the entire Database of ALL the draws out of existence
		}
		else
		{
			return FALSE;
		}

		// Delete the complete Lottery Prize Profile, Optional, will Delete if exists
		$this->db->delete('lottery_prize_profiles', array('lottery_id' => $id));  	// Produces: // DELETE FROM lottery_prize_profiles  WHERE lottery_id = $id
		// Delete any import data information, Optional, will Delete if exists
		$this->db->delete('import_data', array('lottery_id' => $id));  				// Produces: // DELETE FROM import_data WHERE lottery_id = $id

		// And Finally, Delete a lottery profile, leaving no trace of this lottery in the database
		parent::delete($id);
		return TRUE;
	}

	/**
	 * Creates Lottery Database Structure
	 * 
	 * @param	any	$_POST values	Lottery	Field Names: id, ball1, ball2, ball3, ball4, ball5, ball6, ball7, ball8, ball9, extra, draw_date, lottery_id (foreign key)
	 * @return  none
	 */
	public function create_lottery_db($post_fields) 
	{
		// 1. Convert Lottery Name to a Table Name, Replaces any spaces with underscores.
		$name_counter = 0;  // if it does exist, a unique identifier will be added even though the name is the same 
		$lotto_name = $this->lotto_table_convert($post_fields['lottery_name']);
		// 2. Check for existing table name, if exists, add a number at end of name with underscore e.g. lotto_1
		$exists = $this->lotto_table_exists($lotto_name);
		do {
		if ($exists) {
			$name_counter++;
			$lotto_name .= $lotto_name.strval($name_counter);
		}
		// 3. If does not exist, create table
		// 4. Create Starting Date of first Draw
		// 5. Create fields for each ball based on the number drawn
		// 6. Create field for extra ball (bonus)
		$exists = $this->create_lotto_table_fields($lotto_name, $post_fields['balls_drawn'], $post_fields['extra_ball']);
		} while (!$exists);
	}
	/**
	 * Updates Lottery Fields 
	 * 
	 * @param	any	$_POST values	Lottery	Field Names: id, ball1, ball2, ball3, ball4, ball5, ball6, ball7, ball8, ball9, extra, draw_date, lottery_id (foreign key)
	 * @return  boolean
	 */
	public function update_lottery_db($post_fields) 
	{
		// 1. Convert Lottery Name to a Table Name, Replaces any spaces with underscores.
		$lotto_name = $this->lotto_table_convert($post_fields['lottery_name']);
		// 2. Check for existing table name, if exists, add a number at end of name with underscore e.g. lotto_1
		$exists = $this->lotto_table_exists($lotto_name);
		if ($exists) {
		// 3. If does not exist, exist as FALSE
		// 4. Check all fields that exist 
		// 5. Create fields for each ball based on the number drawn
		// 6. Create field for extra ball (bonus)
		$exists = $this->update_lotto_table_fields($lotto_name, $post_fields['balls_drawn'], $post_fields['extra_ball']);
		} 
		else
		{
			return FALSE;	// Table does not exist and exist on FALSE
		}
	return TRUE;	
	}
	/**
	 * Convert Lottery Name to Table name conversion
	 * 
	 * @param	string	$str	Corresponding Lottery Name
	 * @return  string	$str replaced with underscores for spaces
	 */
	public function lotto_table_convert($str)
	{
		return strtolower(str_replace(' ', '_', $str));
	}
	
	/**
	 * If existing Lottery table exists
	 * 
	 * @param	string	$lotto_tbl	Lottery Table Name
	 * @return  boolean	TRUE/FALSE	TRUE (if exists), FALSE (if does not exist, go ahead and create)
	 */
	public function lotto_table_exists($lotto_tbl)
	{
	    return $this->db->table_exists($lotto_tbl);
	}
	/**
	 * If existing Draw from current imported Lottery draw exists
	 * 
	 * @param	string	$lotto_tbl	Lottery Table Name
	 * @param 	array 	$balls		Array of balls drawn for this draw
	 * @param 	boolean $exta		Bonus ball / Extra ball drawn (1 = applies)
	 * @param 	string 	$draw_date	Date of Draw for comparison, if it exists
	 * @return  boolean	TRUE/FALSE	TRUE (if draw exists), FALSE (if draw does not exist, return FALSE)
	 */
	public function lotto_draw_exists($lotto_tbl, $balls, $extra, $draw_date)
	{
		if ($extra)
		{
			$num_extra	= array_pop($balls);		// Retrieve the Extra and Remove the extra number from the array
			if(!$num_extra)				// Check for Extra / Bonus Balls with zero values that indicate a bonus / extra draw					
			{
				$n = 1;
				$compare_balls = array();
				foreach($balls as $ball)
				{
					$compare_balls['ball'.$n] = $ball;
					$n++;
				}
				$compare_balls['extra'] = 0;								// Add the extra / bonus
				$compare_balls['draw_date'] = $draw_date;					// Add the draw date

				$query = $this->db->get_where($lotto_tbl, $compare_balls, 1, 0);	// Limit only 1 row & no offset
			}
			else
			{
 				$query = $this->db->get_where($lotto_tbl, array('draw_date' => $draw_date), 1, 0);	// Limit only 1 row & no offset
			}
		}
		else 
		{
			$query = $this->db->get_where($lotto_tbl, array('draw_date' => $draw_date), 1, 0);	// Limit only 1 row & no offset
		}
	if ($query->num_rows() > 0)
    {
        return TRUE;
    }
    return FALSE;
	}
	/**
	 * Create Lotto Table and Fields
	 * 
	 * @param       string 		$lotto_tbl, $balls_drawn, $extra	Lottery Table Name, Balls Drawn, Extra Ball (TRUE / FALSE)
	 * @return     	TRUE/FALSE	TRUE (if table created), FALSE (error, table not created)
	 */
	public function create_lotto_table_fields($lotto_tbl, $balls_drawn, $extra) 
	{
		// Query Builder, Create Table Query with Tablename,  Add Field 1 ... Field N from Balls Drawn
		// If Extra, Add Field Name Extra
		// Execute Create Table
		// If False, add a number to table name, create tabke again
		// Exit on True, Table Created
		$sql = "CREATE TABLE `".$lotto_tbl."` (`id` INT(11) unsigned NOT NULL AUTO_INCREMENT, ";
		$count_r=1;
		do {
			// Add the number of fields cooresponding to the number of balls drawn
			$sql .= "`ball".$count_r."` INT(2) unsigned, ";
			$count_r++;
			//$sql .= (($count_r!=$balls_drawn) ? ", " : " ");
		} while($count_r<=$balls_drawn);

		if ($extra) 
		{
			// If a bonus / extra ball is included
			$sql .= "`extra` TINYINT(1) unsigned,";
		}
		// Final Query Builder Requirement for Foreign key as lottery_id
		$sql .= "`draw_date` DATE, `lottery_id` INT(11) unsigned NOT NULL COMMENT 'foreign key', PRIMARY KEY (`id`), FOREIGN KEY (`lottery_id`) 
		REFERENCES lottery_profiles(`id`));";
		
		$result = $this->db->query($sql);
	return $result;
	}
	/**
	 * Update Lottery Fields from current Lottery DB, this will alter current table structure either remove columns or adding columns to the database
	 * Can be detremental if done improperly
	 * 
	 * @param       string 		$lotto_tbl, $balls_drawn, $extra	Lottery Table Name, Balls Drawn, Extra Ball (TRUE / FALSE)
	 * @return     	none		no return values on exit of function
	 */
	public function update_lotto_table_fields($lotto_tbl, $balls_drawn, $extra) 
	{
		// Capture the list of Fields from the table
		$fields = $this->db->list_fields($lotto_tbl);
		$fields = array_flip($fields);	// Convert to associative array, id => 0, ball1 => 1, ball2 => 2, etc.
		unset($fields['id']);			// Don't Require
		unset($fields['draw_date']);	// Don't Require
		unset($fields['lottery_id']);	// Don't Require
		unset($fields['sum_draw']);		// Don't Require
		unset($fields['sum_digits']);	// Don't Require
		unset($fields['even']);			// Don't Require
		unset($fields['odd']);			// Don't Require
		unset($fields['range_draw']);	// Don't Require
		unset($fields['repeat_decade']);// Don't Require
		unset($fields['repeat_last']);	// Don't Require
		unset($fields['h_w_c']);		// Don't count h_w_c column in ball count

		if($extra&&isset($fields['extra'])) unset($fields['extra']);
		elseif(!$extra&&(isset($fields['extra']))) $this->dbforge->drop_column($lotto_tbl, 'extra');
		elseif($extra&&(!isset($fields['extra']))) 
		{
			$after = array_key_last($fields);	// get the key value
			$attr = array(
				'extra' => array('type' => 'TINYINT(1) unsigned', 'after' => $after));
				 $this->dbforge->add_column($lotto_tbl, $attr);
		}
		if(isset($fields['extra'])) unset($fields['extra']);	// OK, all done with the extra / bonus ball but remove this field, if the key / value pair is still set

		$field_count = count($fields);
		if($balls_drawn!=$field_count)
		{
			// Ensure we have ball fields to work with
			if($field_count > 0) {
				$last_key = array_key_last($fields);
				// Verify the last key is a ball field before processing
				if(strpos($last_key, 'ball') === 0) {
					$last_ball = intval(substr($last_key, 4));	// Returns the last key in array, strip the 'ball' prefix (4 chars) and return the numeric suffix as an integer
				} else {
					// If no ball fields found, default to balls_drawn
					$last_ball = $balls_drawn;
				}
			} else {
				$last_ball = $balls_drawn;
			}
			
			if($balls_drawn<$field_count)	
			{
				
				$ball_diff = $field_count-$balls_drawn;						// Calculate the balls to be removed, whereas, the field count is larger than the balls drawn
				// We need to drop some columns - but never drop ball0 or negative
				do
				{
					if($last_ball > 0) {  // Safety check to prevent dropping ball0 or negative ball numbers
						$this->dbforge->drop_column($lotto_tbl, 'ball'.$last_ball);
					}
					$last_ball--;
					$ball_diff--;
				} while($ball_diff>0 && $last_ball > 0);	
			}
			else // $balls_drawn>$field_count
			{
				$ball_diff = $balls_drawn-$field_count;						// Calculate the balls to be removed, whereas, the balls drawn is greater than the actual field count in the db
				// We need to add some columns, after the last ball field column
				do
				{
					$ball = strval(intval($last_ball+1));
					$attr = array(
						'ball'.$ball => array('type' => 'INT(2) unsigned', 'after' => 'ball'.$last_ball));
						 $this->dbforge->add_column($lotto_tbl, $attr);
					$last_ball++;
					$ball_diff--;
				} while($ball_diff>0); 	
			}
		}
	}
	/**
	 * Returns Last Drawn Numbers from the Lottery Name
	 * 
	 * @param       $lottery_name		Corresponding Lottery Name
	 * @return     	$last_drawn (object), 'nodraws' (string) or FALSE (If Table does not Exist) 
	 */
	public function last_draw_db($lottery_name)
	{
		$lottery_name = $this->lotto_table_convert($lottery_name); // Converts with Underscores

		if ($this->lotto_table_exists($lottery_name))
		{
			// Only select main draws (where extra != 0), excluding bonus/extra draws (extra = 0)
			// ORDER BY id DESC breaks ties when 2+ rows share the same max draw_date, so this always
			// agrees with db_row()/last_id() on which row is "the latest draw" (see recalc_update()).
			$sql = "SELECT * FROM `".$lottery_name."` WHERE `extra` <> '0' AND `draw_date` IN (SELECT MAX(`draw_date`) FROM `".$lottery_name."` WHERE `extra` <> '0') ORDER BY `id` DESC LIMIT 1";
			$result = $this->db->query($sql);
			$row = $result->row();
			return ($result->num_rows() === 1) ? $row : 'nodraws';
		}
	return FALSE;
	}
	
	/**
	 * Retrieves the first draw from the lottery database table
	 * 
	 * @param       string	$lottery_name		Corresponding lottery name to convert to table name
	 * @return 		object	$row				First draw row object, 'nodraws' if table empty, FALSE if table doesn't exist
	 */
	public function first_draw_db($lottery_name)
	{
		$lottery_name = $this->lotto_table_convert($lottery_name); // Converts with Underscores

		if ($this->lotto_table_exists($lottery_name))
		{
			// Only select main draws (where extra != 0), excluding bonus/extra draws (extra = 0)
			$sql = "SELECT * FROM `".$lottery_name."` WHERE `extra` <> '0' AND `draw_date` IN (SELECT MIN(`draw_date`) FROM `".$lottery_name."` WHERE `extra` <> '0') ORDER BY `id` ASC LIMIT 1";
			$result = $this->db->query($sql);
			$row = $result->row();
			return ($result->num_rows() === 1) ? $row : 'nodraws';
		}
		return FALSE;
	}
	
	/**
	 * Returns total count of draws in the lottery database table
	 * 
	 * @param       string	$lottery_name		Corresponding lottery name to convert to table name
	 * @return 		int		$count				Total number of draws, 0 if table empty, FALSE if table doesn't exist
	 */
	public function count_draws_db($lottery_name)
	{
		$lottery_name = $this->lotto_table_convert($lottery_name); // Converts with Underscores

		if ($this->lotto_table_exists($lottery_name))
		{
			// Only count main draws (where extra != 0), excluding bonus/extra draws (extra = 0)
			$sql = "SELECT COUNT(*) as total FROM `".$lottery_name."` WHERE `extra` <> '0'";
			$result = $this->db->query($sql);
			$row = $result->row();
			return ($row && isset($row->total)) ? intval($row->total) : 0;
		}
		return FALSE;
	}
	
	/**
	 * Returns TRUE if the date is after the first draw date found in the lottery, otherwise return false
	 * 
	 * @param       string	$lottery_name		Corresponding table name of the lottery
	 * @param     	string	$dd 				Corresponding draw date in the format of yyyy-mm-dd as a string
	 * @return 		boolean	$found				TRUE if the csv draw is after the first draw in the db or FALSE if it is not
	 */
	public function skip_next_draw($l_table, $dd)
	{
			$sql = "SELECT * FROM `".$l_table."` WHERE `draw_date` > '".$dd."' LIMIT 1"; // Is it before the first draw in the database?
			$result = $this->db->query($sql);
			
	return ($result->num_rows() != 1 ? FALSE : TRUE);
	}

	/**
	 * Get the previous draw before a specific draw_id
	 * Used for dynamic comparison to show which previous draw numbers appeared in the current draw
	 * 
	 * @param	string	$lottery_name	Table name of the lottery
	 * @param	integer	$draw_id		The draw ID to find the previous draw before
	 * @return	object|null				Previous draw data or NULL if no previous draw exists
	 */
	public function get_previous_draw($lottery_name, $draw_id)
	{
		if (!$this->lotto_table_exists($lottery_name)) {
			return NULL;
		}
		
		// First get the draw_date of the specified draw_id
		$current_draw = $this->db->select('draw_date')
								 ->from($lottery_name)
								 ->where('id', $draw_id)
								 ->limit(1)
								 ->get()
								 ->row();
		
		if (!$current_draw) {
			return NULL;
		}
		
		// Then get the previous draw before that date
		$prev_draw = $this->db->select('*')
							  ->from($lottery_name)
							  ->where('draw_date <', $current_draw->draw_date)
							  ->order_by('draw_date', 'DESC')
							  ->limit(1)
							  ->get()
							  ->row();
		
		return $prev_draw ?: NULL;
	}

	/**
	 * Get a specific draw by its ID
	 * 
	 * @param	string	$lottery_name	Table name of the lottery
	 * @param	integer	$draw_id		The draw ID to fetch
	 * @return	object|null				Draw data or NULL if not found
	 */
	public function get_draw_by_id($lottery_name, $draw_id)
	{
		if (!$this->lotto_table_exists($lottery_name)) {
			return NULL;
		}
		
		$draw = $this->db->select('*')
						 ->from($lottery_name)
						 ->where('id', $draw_id)
						 ->limit(1)
						 ->get()
						 ->row();
		
		return $draw ?: NULL;
	}

	/**
	 * Takes the CSV Row and Queries the database to input the field values
	 * 
	 * @param       $tbl_name (string), $db_values (array)  -- Corresponding Lottery Name and Draw Data Details
	 * @return     	TRUE / FALSE			-- SUCCESS / FAIL for INSERT Lottery Draw */
	public function csv_array_to_query($tbl_name, $db_values)
	{
		foreach ($db_values as $key => $value) {
			if(empty($value)&&$value !=='0') return FALSE;
		}

		$str = $this->db->insert_string($tbl_name, $db_values);

		return $this->db->simple_query($str); // Return TRUE on insert OK or FALSE on failure of insert
	}

	/**
	 * Returns the current count of rows that have been imported from the CSV File
	 * 
	 * @param	integer	$table			id of Lottery Table
	 * @return  integer 				Returns the total number of rows in a lottery, or 0 if no table was provided or false
	 */
	public function db_row_count($table)
	{
		return $this->db->count_all_results($table);
		//return $this->db->count_all($table);
	}

	/**
	 * Returns the number of draws that qualify for statistics calculations (Followers, Friends, H-W-C, etc.)
	 * based on whether "Extra Draw(s)" are included.
	 *
	 * When extra draws are NOT included, only "main" draws count - rows where the `extra` column
	 * is populated (not '0'). When extra draws ARE included, every row in the table counts.
	 *
	 * @param	string	$table			Lottery table name
	 * @param	boolean	$extra_draws	Whether extra draws are included (TRUE = count all rows)
	 * @param	integer	$up_to_id		Optional. Only count draws up to and including this draw id
	 * @return	integer					Qualifying draw count
	 */
	public function qualifying_draw_count($table, $extra_draws = FALSE, $up_to_id = NULL)
	{
		$this->db->reset_query();
		if (!is_null($up_to_id))
		{
			$this->db->where("id <=", intval($up_to_id));
		}
		if (!$extra_draws)
		{
			$this->db->where("extra !=", '0');
		}
		return (int) $this->db->count_all_results($table);
	}

	/**
	 * "Last N" choices for a Draw Range drop down: 50, 100, 200, 300 ... Each choice is listed only when it is at
	 * least $min and there are more draws than the choice. The view always adds "All Draws" after these.
	 *
	 * @param	integer	$min	Smallest choice to offer
	 * @param	integer	$total	Qualifying draws available
	 * @return	array
	 */
	public function draw_range_options($min, $total)
	{
		$tiers = array(50, 100);
		for ($t = 200; $t < $total; $t += 100) $tiers[] = $t;
		$options = array();
		foreach ($tiers as $t)
		{
			if ($t >= $min && $t < $total) $options[] = $t;
		}
		return $options;
	}

	/**
	 * Returns True (for range OK), or False (Out of Bounds Error) in ranges of Lottery Numbers (e.i. 1 to 49), if the extra is included, do a range check also.
	 * 
	 * @param       object	$range_values	array of objects of range values for lottery parameters 	
	 * @param		array $data_values	array of values from current draw being imported
	 * @param		boolean $extra			includes the extra / bonus ball (1) TRUE / (0) FALSE
	 * @return     	TRUE/FALSE			SUCCESS (TRUE) on draw ranges successful or FAIL (FALSE) on a number out of range
	 */
	public function range_check($data_values, $range_values)
	{
		$drawn = $range_values->balls_drawn;
		$max_ball = $range_values->maximum_ball;
		$min_ball = $range_values->minimum_ball;
		
		$ball = 1;
		do 
		{
			if (($data_values['ball'.$ball]<$min_ball)||($data_values['ball'.$ball]>$max_ball)) return FALSE;
			$ball++;
			$drawn--;
		} 
		while($drawn>0);
		
		if ($range_values->extra_ball) 
		{
			$max_extra_ball = $range_values->maximum_extra_ball;
			$min_extra_ball = $range_values->minimum_extra_ball;
			if (($range_values->allow_zero_extra&&$data_values['extra']!=0)&&($data_values['extra']<$min_extra_ball||$data_values['extra']>$max_extra_ball)) return FALSE; 
		}	
	return TRUE; // All Good!
	}

	/**
	 * Returns True If none of the regular balls are duplicate, false if there was duplicate balls found
	 * 
	 * @param		array $data_values	array of values from current draw being imported
	 * @return     	TRUE/FALSE			SUCCESS (TRUE) on duplicate extra ball allowed or Not Applicable (N/A)
	 */
	public function duplicate_regular_drawn($extra, $data_values)
	{
		unset($data_values['draw_date']);
		unset($data_values['lottery_id']);
		if ($extra)
		{
			unset($data_values['extra']);  // Extra Ball not required in this validation
		}

		$c = count($data_values);

		$r = array_unique($data_values); // Rewmove any Duplicates

		if(count($r)<$c) return FALSE; 
		
	return TRUE; // No Duplicates Found in Regular Drawn Set!
	}

	/**
	 * Returns True Duplicate Allowed or N/A, or False if a duplicate is not allowed and extra is duplicated from the drawn numbers
	 * 
	 * @param		integer $drawn			integer value of number of balls drawn in the set
	 * @param		array 	$data_values	array of values from current draw being imported
	 * @param 		boolean $duplicate		allow a duplicate extra (if applies) and returns FALSE if no duplicate values are allowed in the extra / bonus ball
	 * @return     	TRUE/FALSE				SUCCESS (TRUE) on duplicate extra ball allowed or Not Applicable (N/A)
	 */
	public function duplicate_extra_check($drawn, $data_values, $duplicate)
	{
			if (!$duplicate)
			{
				$ball = 1;
				do 
				{
					if ($data_values['ball'.$ball]==$data_values['extra']) return FALSE;
					$ball++;
					$drawn--;
				} 
				while($drawn>0);
			} 
	return TRUE; // Duplicates are allowed, or check to see if extra is NOT duplicated or N/A!
	}

	/**
	 * Returns True if NOT extra or $extra_value = 0 and the extra number is allowed to be zero. False if the extra value is zero but not allowed during the import 
	 * 
	 * @param		boolean	$extra			Lottery has an extra / bonus ball?
	 * @param		integer $extra_value	integer of the extra ball value
	 * @param 		boolean $zero			disallows / allows the extra ball (if it applies) to be imported with a zero value
	 * @return     	TRUE/FALSE				SUCCESS (TRUE) on draw ranges successful or FAIL (FALSE) on a number out of range
	 */
	public function zero_extra_check($extra, $extra_value, $zero)
	{
		if ($extra)		//Extra as part of the game
		{
			// Check that the extra value is 0 AND the extra ball is NOT Allowed. 
			if ($extra_value==0&&!$zero) return FALSE;
		}
	return TRUE; // Zero Extra checks out to be good or N/A!
	}

	/**
	* Returns the next draw date based on the days of the draw
	* 
	* @param	array	Data object of set days of week
	* @param 	string	$current
	* @param 	string	$last_draw
	* @return   string	Next Draw Date 
	*/
	public function next_date($days, $current, $last_draw)
	{
		$offset = 0;	// Counter to find out how many days until next draw day
		$found = FALSE;
		$day_select = array(
						'monday' => $days->monday,
						'tuesday' => $days->tuesday,
						'wednesday' => $days->wednesday,
						'thursday' => $days->thursday,
						'friday' => $days->friday,
						'saturday' => $days->saturday,
						'sunday'	=> $days->sunday
		);
		// Find the current draw day in the array, move the pointer
		// Find the current day of the last draw, do not update the offset
		while($current!=key($day_select))
		{
			next($day_select);
		}

		next($day_select);
		
		while (!$found)
		{
			if(!current($day_select))
			{
				$offset++;
				(key($day_select)=='sunday' ? reset($day_select) : next($day_select));
			}
			else
			{	
				$offset++;
				$found = TRUE;
			}
		}
		return date('D M d, Y', strtotime($last_draw.' + '.$offset.' days')); // Returns, for example, Thursday 23rd April 2020
	}

	/**
	* Returns the first scheduled draw date after the last imported draw that is today or later.
	* Unlike next_date(), draw dates that have passed without being imported are skipped.
	*
	* @param	object	$days		Data object of set days of week
	* @param 	string	$last_draw	Last imported draw date
	* @param 	string	$today		Defaults to the current date
	* @return   string	Upcoming Draw Date (Y-m-d)
	*/
	public function upcoming_draw_date($days, $last_draw, $today = NULL)
	{
		$today = is_null($today) ? date('Y-m-d') : $today;
		$date = $last_draw;
		do
		{
			$date = date('Y-m-d', strtotime($this->next_date($days, $this->return_day($date), $date)));
		}
		while ($date < $today);
		return $date;
	}
	
	/** 
	* Load Draws with Draw Number (Original method - kept for backwards compatibility)
	* 
	* @param 	string	$table
	* @param 	int		$limit
	* @param 	boolean $trnd
	* @return   object	Database Object of draws
	*/
	public function load_draws($table, $limit = 100, $trnd = 0)
	{
		// MySQL's (@var:=@var-1) decrements BEFORE assignment
		// For "Last 100" to start at draw number 100, we need @draw_number = 101
		$range = $limit + 1; // Add 1 to account for MySQL's pre-decrement behavior
		$this->db->query('SET @draw_number = '.$range.'; '); // Add a Draw Number to the Draw List
		$where = (!$trnd ? '' : ' WHERE extra <> "0"');
		$query = $this->db->query('SELECT *, 
				(@draw_number:=@draw_number - 1) AS draw 
				FROM '.$table.$where. 
				' ORDER BY draw_date DESC LIMIT '.$limit);				
	return $query->result(); 	// Return the Draw History
	}

	/** 
	* Load Draws with Pagination Support for Better Performance
	* 
	* @param 	string	$table
	* @param 	int		$limit 		Records per page
	* @param 	int 	$offset 	Starting point
	* @param 	boolean $trnd		Filter for trend analysis
	* @param 	int		$total_range Total range for draw numbering
	* @return   object	Database Object of draws
	*/
	public function load_draws_paginated($table, $limit = 100, $offset = 0, $trnd = 0, $requested_range = null)
	{
		// If requested_range is not provided, get the total count
		if ($requested_range === null) {
			$count_where = (!$trnd ? '' : ' WHERE extra <> "0"');
			$count_query = $this->db->query('SELECT COUNT(*) as total FROM '.$table.$count_where);
			$requested_range = $count_query->row()->total;
		}
		
		// Ensure we don't try to fetch data beyond what's available
		// If offset is beyond the requested range, return empty result
		if ($offset >= $requested_range) {
			return array();
		}
		
		// Calculate starting draw number for this page
		// For "Last 100": page 1 should start at 100, page 2 at (100-limit), etc.
		$desired_start_number = $requested_range - $offset;
		
		// Ensure we don't go below draw number 1
		if ($desired_start_number <= 0) {
			$desired_start_number = 1;
		}
		
		// MySQL's (@var:=@var-1) decrements BEFORE assignment
		// So to get first row as N, we need to set @var = N+1
		$this->db->query('SET @draw_number = '.($desired_start_number + 1).'; '); 
		$where = (!$trnd ? '' : ' WHERE extra <> "0"');
		$query = $this->db->query('SELECT *, 
				(@draw_number:=@draw_number - 1) AS draw 
				FROM '.$table.$where. 
				' ORDER BY draw_date DESC LIMIT '.$limit.($offset > 0 ? ' OFFSET '.$offset : ''));				
		
		return $query->result(); 	
	}

	/** 
	* Get total count of draws for pagination
	* 
	* @param 	string	$table
	* @param 	boolean $trnd
	* @return   int		Total number of draws
	*/
	public function get_draws_count($table, $trnd = 0)
	{
		$where = (!$trnd ? '' : ' WHERE extra <> "0"');
		$query = $this->db->query('SELECT COUNT(*) as total FROM '.$table.$where);
		return $query->row()->total;
	}

	/** 
	* Insert Draw with Draw Number
	* 
	* @param	string	$table		Current table of the Lottery Draws
	* @param 	array	$data		key / value pairs of new draw to be inserted
	* @return   integer				returns the next ID number for the record	 
	*/
	public function insert_draw($table, $data)
	{
		// Ensure the h_w_c column exists before inserting.
		$col_check = $this->db->query("SHOW COLUMNS FROM `{$table}` LIKE 'h_w_c'");
		if ($col_check->num_rows() === 0)
		{
			$this->db->query("ALTER TABLE `{$table}` ADD COLUMN `h_w_c` VARCHAR(20) NULL DEFAULT NULL");
		}

		$this->db->set($data);		// Set the query with the key / value pairs
		$this->db->insert($table);	// Query insert a new record
	return $this->db->insert_id();	// Return the latest id
	}

	/** 
	* Update Draw()s with Draw Number(s)
	* 
	* @param	string	$table		Current table of the Lottery Draws
	* @param 	array	$data		key / value pairs of new draw to be inserted
	* @return   boolean	TRUE / FALSE, All Records successfully updated / A Record failed to update
	*/
	public function update_draws($table, $data)
	{
		$this->db->where('id', $data['id']);
	return $this->db->update($table, $data);
	}

	/** 
	* Move Post Values to Update Array for Editing Draw(s)
	* 
	* @param	object	$data		Current table of the Lottery Draws
	* @param 	integer	$drawn		key / value pairs of new draw to be inserted
	* @param	boolean $extra		If lottery has an extra ball
	* @return   boolean	TRUE / FALSE, All Records successfully updated / A Record failed to update
	*/
	public function update_from_post($data, $tbl, $drawn, $extra)
	{
		// Draw Updates need to be passed like this ->
		// 0 => id, ball1, ball2, ball3, ball4, ball5, ball6, extra, lottery_id
		// 1 => id, ball1, ball2, ball3, ball4, ball5, ball6, extra, lottery_id

			$c = count($data['draw[]']);
			$ld = array();

			for ($i = 0; $i < $c; $i++) 
			{
				$ld['id'] = $data['draw[]'][$i];
				$ld['ball1'] = $data['ball_1[]'][$i];
				$ld['ball2'] = $data['ball_2[]'][$i];
				$ld['ball3'] = $data['ball_3[]'][$i];
				if(intval($drawn)>=4) $ld['ball4'] = $data['ball_4[]'][$i];
				if(intval($drawn)>=5) $ld['ball5'] = $data['ball_5[]'][$i];
				if(intval($drawn)>=6) $ld['ball6'] = $data['ball_6[]'][$i];
				if(intval($drawn)>=7) $ld['ball7'] = $data['ball_7[]'][$i];
				if(intval($drawn)>=8) $ld['ball8'] = $data['ball_8[]'][$i];
				if(intval($drawn)>=9) $ld['ball9'] = $data['ball_9[]'][$i];
				if ($extra) $ld['extra'] = $data['extra[]'][$i];
				$ld['lottery_id'] = $data['lottery_id'];
				$success = $this->update_draws($tbl, $ld);
				unset($ld); 
			}
		return $success;	
	}
	/**
	 * Function to check if there are prior draws in the database
	 * @param string $table_name	// Name of the lottery table
	 * @param date   $start_date	// Start date of first draw
	 * @return integer $query->num_rows()	// Returns the number of rows in the query      
	 */
	public function check_prior_draws($table_name, $start_date) {
		if (empty($start_date)) return 0; // Guard against NULL/empty date causing invalid SQL
		// Only check main draws (where extra != 0), excluding bonus/extra draws (extra = 0)
		$this->db->where('draw_date <', $start_date);
		$this->db->where('extra !=', '0');
		$query = $this->db->get($table_name);
		$rows = $this->db->affected_rows(); // $query->num_rows(); Error on some servers
		if ($rows > 0) {
			return $rows;
		} else {
			return 0; // No prior draws found
		}
	}
	/** 
	* Returns TRUE or FALSE for a url (with or without http:/https) active DNS
	* 
	* @param	string 	$domain	URL of web address
	* @return   boolean	TRUE / URL is successfully active, FALSE/ URL is not active or a problem with the syntax
	*/
	public function is_valid_domain($domain)
	{
		$validation = FALSE;
		/*Parse URL*/    
		$urlparts = parse_url(filter_var($domain, FILTER_SANITIZE_URL));
		/*Check host exist else path assign to host*/    
		if(!isset($urlparts['host']))
		{
			$urlparts['host'] = $urlparts['path'];
		}
	
		if($urlparts['host']!='')
		{
		   /*Add scheme if not found*/        
		   if (!isset($urlparts['scheme']))
		   	{
				$urlparts['scheme'] = 'http';
			}
			/*Validation*/ 
			if(checkdnsrr($urlparts['host'], 'A') && in_array($urlparts['scheme'],array('http','https')) && ip2long($urlparts['host']) === FALSE)
			{ 
				$urlparts['host'] = preg_replace('/^www\./', '', $urlparts['host']);
				$url = $urlparts['scheme'].'://'.$urlparts['host']. "/";            
				
				if (filter_var($url, FILTER_VALIDATE_URL) !== false && @get_headers($url)) 
				{
					$validation = TRUE;
				}
			}
		}
	return $validation;
	}
	/**
	 * Returns the import data, allow import of a 0 bonus / extra, CSV Files (column 0, 1, 2 etc), Lottery imported file or Lottery imported csv url
	 * 
	 * @param       integer	$lotto_id	Foriegn Key to the orresponding Lottery
	 * @return     	object 	$result		Return row, if import data previously exists, else no record and return false			
	 */
	public function import_data_retrieve($lotto_id)
	{

			$sql = "SELECT * FROM `import_data` WHERE `lottery_id`=".$lotto_id." LIMIT 1";
			$result = $this->db->query($sql);
			
			if (empty($result->row())) return FALSE;
	return $result->result_object;
	}
	/**
     * Get the column index for the draw date from the CSV header
     *
     * @param array $header The CSV header row
     * @return int|false The column index or false if not found
     */
    public function get_draw_date_column_index($header) {
        foreach ($header as $index => $column_name) {
            if (stripos($column_name, 'date') !== false) {
                return $index;
            }
        }
        return false;
    }
	/** 
	* Insert Draw with Draw Number
	* 
	* @param 	array	$data		key / value pairs of new draw to be inserted / updated
	* @return   none	
	*/
	public function import_data_save($data)
	{
		if (!$this->import_data_retrieve($data['lottery_id'])) 
		{
			$this->db->set($data);		// Set the query with the key / value pairs
			$this->db->insert('import_data');
		}
		else
		{
			$this->db->set($data);		// Set the query with the key / value pairs
			$this->db->where('lottery_id', $data['lottery_id']);
			$this->db->update('import_data');
		}
	}

	/**
	 * Returns the Lottery Prize Profile, if does not exist return FALSE
	 * 
	 * @param       integer	$lotto_id	Foriegn Key to the orresponding Lottery
	 * @return     	object 	$result		Return row, if prize profile previously exists, else no record found and return false			
	 */
	public function prizes_data_retrieve($lotto_id)
	{

			$sql = "SELECT * FROM `lottery_prize_profiles` WHERE `lottery_id`=".$lotto_id." LIMIT 1";
			$result = $this->db->query($sql);
			
			if (empty($result->row())) return FALSE;
	return $result->result_object;
	}
	/** 
	* Insert / Update Prize Profile of current lottery
	* 
	* @param 	array	$data		key / value pairs of new Prize Profile to be inserted / updated
	* @return   none	
	*/
	public function prizes_data_save($data)
	{
		if (!$this->prizes_data_retrieve($data['lottery_id'])) 
		{
			$this->db->set($data);		// Set the query with the key / value pairs
			$this->db->insert('lottery_prize_profiles');
		}
		else
		{
			$this->db->set($data);		// Set the query with the key / value pairs
			$this->db->where('lottery_id', $data['lottery_id']);
			$this->db->update('lottery_prize_profiles');
		}
	}
	/** 
	* Drawn_only, Only the drawn numbers returned without the date of the draw
	* 
	* @param 	array	$draw		Includes the date and numbers drawn
	* @return   array	$numbers	Includes the numbers drawn without the date
	*/
	public function drawn_only($draw)
	{
		unset($draw[0]);				// Remove the date
		$numbers = array_values($draw);	// Reindex the array
	return $numbers;					// Return the drawn numbers without the date
	}

	/** 
	* list_prizes, Returns the field values of the lottery prize table with the id and lottery id removed
	* 
	* @param 	integer	$max			Maximum number of balls that are played
	* @param 	boolean $extra			If an extra is included, TRUE / FALSE
	* @return   array	$field names	Prize Field Names only from the number of balls drawn
	*/
	public function list_prizes($max, $extra)
	{
		$prizes = array();	// Create a single dimensional array of the field values of the 'lottery_prizes' table
		$prizes = $this->db->list_fields('lottery_prize_profiles');
		unset($prizes[0]); 	// unset id 
		unset($prizes[19]); // unset lottery_id
		rsort($prizes);		// Sort the Field Values in Descending Order
		$c = 0; 			// counter
		foreach($prizes as $prize)
		{
			if(intval(substr($prize, 0, 1))>intval($max)) unset($prizes[$c]);
		// Remove all Extra prize options, if FALSE
			if(!$extra) 
			{
				if (strstr( $prize, 'extra')) unset($prizes[$c]);
			}
			$c++;
		}
	return array_values($prizes);	// Reindex the array
	}

	/** 
	* load_prizes, Returns the field values of the lottery prize table with the id and lottery id removed
	* 
	* @param 	integer	$id					Lottery id of given lottery profile
	* @return   array	$result or FALSE 	Returns array of prizes for the given lottery profile, returns FALSE on no prizes associated with given lottery profile
	**/
	public function load_prizes($id)
	{
		$query = $this->db->query('SELECT `extra`, `1_win`, `1_win_extra`, `2_win`, `2_win_extra`, `3_win`, 
		`3_win_extra`, `4_win`, `4_win_extra`, `5_win`, `5_win_extra`, `6_win`, `6_win_extra`, 
		`7_win`, `7_win_extra`, `8_win`, `8_win_extra`, `9_win` FROM `lottery_prize_profiles` WHERE lottery_id='.$id);					
		
	$result = $query->row_array(); 	// Return the Prize Profile

	return (!empty($result) ? $result : FALSE); 
	}
	/** 
	* prize_nulled, Iterates the submitted prize category values comparing with the set prizes in the database for any prize categories removed
	* 
	* @param 	array	$submit_prizes		$POST values of the submitted prizes before SAVE
	* @param 	array	$db_prizes			Database values of prizes before SAVE
	* @return   array	$prizes 			Returns array of prizes for the lottery profile, return FALSE on no prizes associated with lottery
	**/
	public function prize_nulled($submit_prizes, $db_prizes)
	{
		// If no existing prize profile exists, just return the submitted prizes
		if (empty($db_prizes) || !is_array($db_prizes)) {
			return (!empty($submit_prizes) ? $submit_prizes : FALSE);
		}
		
		foreach ($db_prizes as $prize => $active)
		{
			if ((!isset($submit_prizes[$prize])&&$db_prizes[$prize]==$active))
				$submit_prizes[$prize] = NULL; // If it was a set prize category then deactivate it
		}

	return (!empty($submit_prizes) ? $submit_prizes : FALSE); 
	}
	
	/**
	 * Add Draw input boxes to the latest draw
	 * 
	 * @param	str	$last		Data Object			
	 * @return	str				Day of Draw 
	 */
	public function return_day($last)
	{
		$unixTimestamp = strtotime($last);  	// Convert the date string into a unix timestamp.
		return strtolower(date("l", $unixTimestamp));	
	}

	/**
	 * Update the lastdate field in lottery_profiles table
	 * 
	 * @param	int		$lottery_id		Lottery ID
	 * @param	string	$last_date		Last draw date in MySQL format (YYYY-MM-DD)
	 * @return	bool					TRUE on success, FALSE on failure
	 */
	public function update_lastdraw($lottery_id, $last_date)
	{
		$data = array('lastdate' => $last_date);
		$this->db->where('id', $lottery_id);
		return $this->db->update('lottery_profiles', $data);
	}

	/**
	 * Get the most recent draw date from a lottery table
	 * 
	 * @param	string	$table_name		Lottery table name
	 * @return	string|false			Last draw date in MySQL format or FALSE if no draws
	 */
	public function get_latest_draw_date($table_name)
	{
		if ($this->lotto_table_exists($table_name)) {
			// Only consider main draws (where extra != 0), excluding bonus/extra draws (extra = 0)
			$this->db->select('MAX(draw_date) as latest_date');
			$this->db->from($table_name);
			$this->db->where('extra !=', '0');
			$result = $this->db->get();
			
			if ($result->num_rows() > 0) {
				$row = $result->row();
				return $row->latest_date;
			}
		}
		return FALSE;
	}

	/**
	 * Calculate the date when required draws will be reached based on weekly schedule
	 * 
	 * @param	object	$lottery			Lottery object with draw schedule
	 * @param	int		$current_draws		Current number of draws
	 * @param	int		$required_draws		Required number of draws
	 * @return	string|false				Formatted date string or FALSE on error
	 */
	public function calculate_next_prediction_date($lottery, $current_draws, $required_draws)
	{
		// Get the table name
		$table_name = $this->lotto_table_convert($lottery->lottery_name);
		
		// Get the last draw date
		$last_draw_date = $this->get_latest_draw_date($table_name);
		if ($last_draw_date === FALSE) {
			return FALSE;
		}
		
		// Calculate how many more draws are needed
		$draws_remaining = $required_draws - $current_draws;
		
		// Build array of enabled draw days (0 = Sunday, 6 = Saturday)
		$draw_days = array();
		if ($lottery->sunday == 1) $draw_days[] = 0;
		if ($lottery->monday == 1) $draw_days[] = 1;
		if ($lottery->tuesday == 1) $draw_days[] = 2;
		if ($lottery->wednesday == 1) $draw_days[] = 3;
		if ($lottery->thursday == 1) $draw_days[] = 4;
		if ($lottery->friday == 1) $draw_days[] = 5;
		if ($lottery->saturday == 1) $draw_days[] = 6;
		
		// If no draw days are set, return FALSE
		if (empty($draw_days)) {
			return FALSE;
		}
		
		// Start from the last draw date and count forward
		$current_date = new DateTime($last_draw_date);
		$draws_counted = 0;
		
		// Move forward through dates until we reach the required number of draws
		while ($draws_counted < $draws_remaining) {
			// Move to next day
			$current_date->modify('+1 day');
			
			// Check if this day is a draw day
			$day_of_week = (int)$current_date->format('w'); // 0 = Sunday, 6 = Saturday
			if (in_array($day_of_week, $draw_days)) {
				$draws_counted++;
			}
		}
		
		// Format the date: "Wednesday, April 29, 2026"
		return $current_date->format('l, F j, Y');
	}
}