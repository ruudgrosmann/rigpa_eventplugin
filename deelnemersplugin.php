<?php
/*
Plugin Name:  deelnemersplugin
Description:  tonen van deelnemerslijsten
Version:      1.0
Author:       Ruud Grosmann
License:      GPL2
License URI:  https://www.gnu.org/licenses/gpl-2.0.html
*/

	defined( 'ABSPATH' ) || die( 'No direct script access allowed!' );

		// deze functie gebruikt NIET de constante om logging uit te zetten.
		// Doet het altijd dus.
		function add_log ($string) {
            $root = dirname(__FILE__) . '/../..';
            $fp = fopen($root . '/dplog', 'a');
            fwrite($fp, $string . "\n");
            fclose ($fp);
		}
		function haalitems($items, $args) {
			add_log ('haalitems');
			add_log (json_encode ($items));
			$goedgekeurd = array ();
			$is_editor = in_array ( 'editor', wp_get_current_user()->roles);

			foreach ($items as $item) {
				add_log ('item.' . $item->title);
				if (!(($item->title == 'email') and $is_editor)) {
					array_push($goedgekeurd, $item);
				}
			}
			return $goedgekeurd;
		}
	final class DeelnemersPlugin {
		const LOGGING = false;

		public function add_logging ($string) {
			if (! self::LOGGING) {return;}
			
            $root = dirname(__FILE__) . '/../..';
            $fp = fopen($root . '/dplog', 'a');
            fwrite($fp, $string . "\n");
            fclose ($fp);
		}
		public function rnd () {
			return rand (0, 100);
		}
		private function in_rij ($elt, $arr) {
			if (is_array ($elt)) {
				foreach ($elt as $member) {
					if (in_array ($member, $arr)) return true;
				}
				return false;
			} else {
				return in_array ($elt, $arr);
			}
		}
		// om de permalinks werkend te krijgen, moest in AllowOverrride 
		// veranderen van None in All in apache2.conf
		public function verwerk_form () {
			session_start();
			foreach ([ 'bericht', 'naam', 'telefoon'] as $veld) {
				$_SESSION[$veld] = $_POST[$veld];
			}
			$_SESSION['tester'] = $this->rnd();
			wp_redirect (get_site_url() . '/verwerkt');
		}
		public function verwerk_eventform () {
			session_start();
			$_SESSION['events'] = $_POST['events'];
			$redpag = get_option('dp_example_plugin_options')['lijstpagina'];
			wp_redirect (get_site_url() . '/' . $redpag);
		}
/*
		function handle_form_submission() {
			$this->add_logging ("handle form:" . json_encode($_POST));
			if (isset($_POST['ruudform1'])) {
				$this->add_logging ('loc005c: ' . $_POST['naam']);
				$this->add_logging ('loc005d: ' . $_POST['telefoon']);
				session_start();
				$_SESSION['ruudmsg2'] =  'ruudform1: ' . $_POST['bericht'];
				foreach ([ 'bericht', 'naam', 'telefoon'] as $veld) {
					$_SESSION[$veld] = $_POST[$veld];
				}
			}
		}
*/
		public function getitems($items, $menu, $args) {
			$this->add_logging ('     getitems(loc06)');
			$this->add_logging (json_encode ($items));
			$goedgekeurd = array ();
			$this->add_logging ('     getitems(loc06a)');
			$is_editor = $this->has_role ( wp_get_current_user(), 'editor');
			$this->add_logging ('     getitems(loc06b)');

			foreach ($items as $item) {
				$this->add_logging ('item.' . $item->title);
				if (!(($item->title == 'email') and $is_editor)) {
					$this->add_logging ('     niet email en editor.');
					array_push($goedgekeurd, $item);
				}
			}
			return $goedgekeurd;
		}
		public function __construct() {
			//add_action ('init', array ($this, 'handle_form_submission'));
			add_action ('admin_post_doeruudform1',
						array ($this, 'verwerk_form'));
			add_action ('admin_post_nopriv_doeruudform1',
						array ($this, 'verwerk_form'));
			add_action ('admin_post_doeeventform',
						array ($this, 'verwerk_eventform'));
			add_action ('admin_post_nopriv_doeeventform',
						array ($this, 'verwerk_eventform'));
			add_filter('wp_nav_menu_items', array ($this, 'getitems'), 20, 2); 
			//add_filter( 'render_block_core/navigation', 'haalitems', 10, 2); 
			//add_filter('wp_nav_menu_items', 'getitems', 10, 2); 

			// add assets
			add_action ('wp_enqueue_scripts', array ($this, 'load_assets'));
			// add shortcodes
			add_shortcode('userinfo', array ($this, 'users'));
			add_shortcode('eventinfo', array ($this, 'eventdump'));
			add_shortcode('ruudform1', array ($this, 'test5'));
			add_shortcode('eventselect', array ($this, 'eventform'));
			add_shortcode('deelnemerslijst', array ($this, 'eventlist'));
			add_shortcode('eventnaam', array ($this, 'eventname'));
			add_shortcode('showdata', array ($this, 'showpost'));
			add_shortcode('revisie', array ($this, 'getRevision'));
		}
		public function load_assets()  {
			wp_enqueue_style ('deelnemersplugin',
					plugin_dir_url( __FILE__) . 'css/deelnemersplugin.css', array(),
					1, 'all');
			wp_enqueue_script ('deelnemersplugin',
					plugin_dir_url( __FILE__) . 'js/deelnemersplugin.js',
					array('jquery'),
					1, true);
		}
		public function toegestane_rollen () {
			$rollen_val = get_option('dp_example_plugin_options')['rollen'];
			$rollen = ($rollen_val == '' ? [] : explode (',',
					get_option('dp_example_plugin_options')['rollen']));
			array_push ($rollen, 'administrator');
			return array_unique ($rollen);
		}
		public function getarraysql($arr) {
			return ('('. join(', ', $arr) . ')');
		}
		public function getEventseriesMetEvent($eids) {
			global $wpdb;
			$coll = array ();
			$sql = "select distinct series_post_id from " .
				"wp_tec_series_relationships where event_post_id in " .  $eids;

			$result = $wpdb->get_results($sql); 

			foreach ($result as $rij) {
				array_push ($coll, $rij->series_post_id);
			}
			return $coll;
		}
		public function getticketids ($ids) {
			global $wpdb;
			$sql = "select post_id from wp_postmeta where meta_key = '_tribe_wooticket_event' and meta_value in " .  $ids;
          
			//echo "<p>" . $sql . "</p>";
			$result = $wpdb->get_results($sql);
			//echo "<p>" . json_encode ($rij) . "</p>";
			$postids = array ();
			foreach ($result as $rij) {
				//echo "<p>" . $rij->post_id . "</p>";
				array_push ($postids, $rij->post_id);
			}
			return $postids;
		}
		public function getEventsVanafVandaag () {
			global $wpdb;
			$eventids = array ();
			$gisteren = date('Y-m-d',strtotime("-1 days"));

			$patt = (isset ($atts ['class']) ?
									' class="' . $atts['class'] . '"' : '');
			$sql = "select id, post_title, start_date " .
					"from wp_posts p, wp_tec_events e " .
					"where post_status = 'publish' " .
					"and post_type = 'tribe_events' and e.post_id = p.id " .
					" and e.start_date > '" . $gisteren . "'";
			$this->add_logging ( 'loc005e: ' . $sql);
			//add_log ( 'LOC005f: '); onconditioneel
			$result = $wpdb->get_results($sql); 
			foreach ($result as $rij) {
				$datum = $rij->start_date;
				// haal tijd van start_date af
				$datum = explode (' ', $rij->start_date) [0];
				$eventids [ $rij->id] = array ( $rij->post_title, $datum);
			}
			return $eventids;
		}
		public function getEventSelect($xevents) {
			$select = "<select name='events'>";
			$hash = array ();
			// draai om, maak hash van arrays. De keys zijn de events met hun
			// datum, zoals 'Vier seizoenen meditatie / Groningen @
			// 2025-09-20'. Ze hebben 
			// als value een array van ids, want het is technisch mogelijk om
			// verschillende events te hebben met de genoemde key.
			foreach ($xevents as $key => $val) {
				$waarde = join (' @ ', $val);
				$waarde = '(' . $val[1] . ') ' . $val[0];
				if (! isset ($hash[$waarde])) { $hash [$waarde] = array (); }
				array_push ($hash[$waarde], $key);
			}
			$keys = array_keys ($hash);
			sort ($keys);
			foreach ($keys as $elm) {
				$select .= "<option value='" . join (',', $hash[$elm]) . "'>" .
					$elm . "</option>\n";
			}
			$select .=  "</select>\n";
			return $select;
		}
		public function eventdump ($atts) {
			$eventids = $this->getEventsVanafVandaag ();
			$uitvoer = '<p>R: ' . json_encode ($eventids);
			$uitvoer .= '</p>';
			return $uitvoer;
		}
		private function has_role ($g, $r) {
			return $this->in_rij ($r, $g->roles);
		}
		public function users ($atts) {
			$gebruiker = wp_get_current_user();
			$uitvoer = '<p class="fancy">user: ' . $gebruiker->user_nicename;
			$uitvoer .= ', rollen: ';
			$uitvoer .= join ('|', $gebruiker->roles) ;
			$uitvoer .= '</p>';
			if ($this->has_role ($gebruiker, 'editor')) {
				$uitvoer .= '<p>je hebt de <i>redacteur</i>-rol</p>';
			}
			return $uitvoer;
		}
		public function eventform () {
			$uitvoer = '';
			if ($this->has_role (wp_get_current_user() ,
								$this->toegestane_rollen())) {
				return "<form id='eventform' class='eventform'  action='" .
					esc_url( admin_url('admin-post.php')) .
					"' method='post'>" .
					"<input type='hidden' name='action' value='doeeventform' />" .
					$this->getEventSelect ( $this->getEventsVanafVandaag ()) .
					"<br><button type='submit'>OK</button>
				</form>";
			} else {
				return "<p>Je hebt niet de rechten om deze actie uit te voeren</p>";
			}
		}
		// haal titel op van eerste record
		public function getTitle ( $id) {
			global $wpdb;
			$sql = "select post_title from wp_posts where " .
					"id = " . $id ;
			//$this->add_logging ("getTitle: sql: " . $sql);
			$result = $wpdb->get_results($sql); 
			foreach ($result as $rij) {
				return ($rij->post_title);
			}
			return $sql;
		}
		public function getMeta ( $id) {
			global $wpdb;
			$res = array ( "postid" => $id);
			$sql = "select meta_key, meta_value from wp_postmeta where " .
					"post_id = " . $id;
			//$this->add_logging ("getMeta: sql: " . $sql);
			$result = $wpdb->get_results($sql); 
			foreach ($result as $rij) {
				$res[ $rij->meta_key] = $rij->meta_value;
			}
			//$this->add_logging ("getMeta:" . json_encode($res));
			return $res;
		}
		// twee argumenten: een lijst met de ticketids en een lijst met de ids
		// van de eventseries.
		public function deelnemertabel ($ids, $serieids) {
			$tekst = join ('=+=', $ids);
			$this->add_logging ( 'loc008: ' . $tekst);
			$this->add_logging ( 'loc008a: ' . join ('<+>', $serieids));
			$resultaat = "<table class='events'><thead><tr>";
			foreach (['post', 'naam', 'email', 'produkt', 'serie'] as $koltitel) {
				$resultaat .= "<td>" . $koltitel . "</td>";
			}
	        $resultaat .= "</tr></thead>\n<tbody>";
			foreach($ids as $val) {
				$meta = $this->getMeta ( $val);
            	$resultaat .= "<tr><td class='post'>#" . $meta ['postid'] . "</td>\n<td>" .
								$meta ['_tribe_tickets_full_name'] . "</td>\n<td>" .
								$meta ['_tribe_tickets_email'] . "</td>\n<td>" .
								$this->getTitle ($meta ['_tribe_wooticket_product']) .
								"</td><td class='scol'>" .
								(in_array ($meta ['_tribe_wooticket_event'],
										$serieids) ? '✓' : ' ') .
				                "</td></tr>";
			}
        	$resultaat .= "</tbody></table>";
        	$resultaat .= "<p>(" . count ($ids) . " deelnemers)</p>";
			return $resultaat;
		}
		public function eventname () {
			session_start();
			$eventIds = explode (',', $_SESSION['events']);
			return $this->getTitle ($eventIds[0]);
		}
		public function eventlist () {
			$uitvoer = '';
			session_start();
			if ($this->has_role (wp_get_current_user() ,
								$this->toegestane_rollen())) {
				$eventIds = explode (',', $_SESSION['events']);
				$serieIds = $this->getEventseriesMetEvent ($this->getarraysql ($eventIds));
				return "<form id='dlijst' class='eventform' action='" .
					get_home_url () .
					"' method='post'>" .
					$this->deelnemertabel ( $this->getticketids (
									$this->getarraysql (
										array_merge ($eventIds, $serieIds))), $serieIds) .
/*
					"<p>evenement: " . $this->eventname() . "</p>\n" .
					"<p>events: " . join ('+', $eventIds) . "</p>\n" .
					"<p>series: " . join ('=', $serieIds) . "</p>\n" .
					"<p>tickets: " . join ('=', $this->getticketids (
							$this->getarraysql (
							array_merge ($eventIds, $serieIds)))) . "</p>\n" .
*/
					"<br><button type='submit'>OK</button></form>" .
					"<p id='versie'>" . $this->getVersie() . "</p>";
			} else {
				return "<p>Je hebt niet de rechten om dit te bekijken</p>";
			}
		}
		public function test5 () {
			// dit is een manier om een postactie te doen:
			// de actie admin_post_doeruudform1 wordt geactiveerd.
			return "<form id='ruudform1' class='ruudform'  action='" .
				esc_url( admin_url('admin-post.php')) .
				"' method='post'>" .
				"<input type='hidden' name='action' value='doeruudform1' />
				<table><tr><td>
					<table class='noborder'>
						<tr><td>naam:</td>
							<td><input type='text' name='naam'/></td></tr>
						<tr><td>telefoon:</td>
							<td><input type='tel' name='telefoon'/></td></tr>
					</table>
				</td><td>
				<label>bericht:</label><textarea name='bericht'></textarea><br>
				</td></tr></table>
				<button type='submit' name='ruudform1'>Sla deze op</button>
			</form>";
			// en de button is de tweede manier: er is een routine die
			// bij een form submit afgaat (handle_form_submission)
			// en in actie komt als het om een ruudform1-post gaat.
		}
		// lees releasefile en haal release uit rev-element
		private function getVersie () {
            $root = dirname(__FILE__);
            $fp = fopen($root . '/release.xml', 'r');
            $tekst = fread($fp, 100);
            fclose ($fp);
		    preg_match("/rev>(.*)<.rev>/", $tekst, $matches);
		    $revisie = $matches [1];
			if ($revisie == '') {$revisie = 'default'; }
			return $revisie;
		}
		public function getRevision () {
			return "<p class='revisie'>Versie " . $this->getVersie() . "</p>";
		}
		public function showpost () {
			session_start();
			if ($this->has_role (wp_get_current_user() ,
								$this->toegestane_rollen())) {
				$uitvoer = "<p>Naam " . $_SESSION['naam'] . "</p>";
				$uitvoer .= "<p>Telefoon " . $_SESSION['telefoon'] . "</p>";
				$uitvoer .= "<p>Tester " . $_SESSION['tester'] . "</p>";
				
			} else {
			}
			$uitvoer .= "<p>site url is " . get_site_url() . "</p>";
			$uitvoer .= "<p>Het bericht is " . $_SESSION['bericht'] . "</p>";
			return $uitvoer;
		}
	}
	new DeelnemersPlugin;

	add_action( 'admin_menu', 'dp_add_settings_page');
	add_action( 'admin_init', 'dp_register_settings');
	function dp_render_plugin_settings_page() {
		echo "<h2>deelnemersplugin-settings</h2>";
		echo '<form action="options.php" method="post">';
		settings_fields( 'dp_example_plugin_options' );
		do_settings_sections( 'dp_example_plugin' );
		echo '<input name="submit" class="button button-primary" type="submit" value="sla op" />';
		echo '</form>';
	}
	function dp_register_settings() {
		register_setting( 'dp_example_plugin_options',
							'dp_example_plugin_options',
							'dp_example_plugin_options_validate' );
		add_settings_section( 'deelnemerslijst',
							'instellingen deelnemerslijst',
							'dp_plugin_section_text',
							'dp_example_plugin' );
		add_settings_field( 'dp_plugin_roles_id',
							'toegestane rollen voor deelnemerslijst',
							'dp_plugin_setting_roles',
							'dp_example_plugin',
							'deelnemerslijst' );
		add_settings_field( 'dp_plugin_listpage_id',
							'pagina voor resultaat',
							'dp_plugin_setting_lijstpagina',
							'dp_example_plugin',
							'deelnemerslijst' );
	}
	function dp_add_settings_page() {
		add_options_page( 'Deelnemersplugin-pagina', 'deelnemersplugin',
			'manage_options',
			'dp_example_plugin',
			'dp_render_plugin_settings_page' );
	}
	function dp_example_plugin_options_validate( $input ) {
		$newinput = array();
		$newinput['rollen'] = trim( $input['rollen'] );
		$newinput['lijstpagina'] = trim( $input['lijstpagina'] );
		if ($newinput['lijstpagina'] == '') {
			$newinput['lijstpagina'] == 'default';
		}

		return $newinput;
	}
	function dp_plugin_section_text() {
		echo '<p>Hier kunnen algemene instellingen worden ingevoerd</p>';
	}
	function dp_plugin_setting_roles() {
		$options = get_option( 'dp_example_plugin_options' );
		echo "<input id='dp_plugin_roles_id' name='dp_example_plugin_options[rollen]' type='text' value='" . esc_attr( $options['rollen'] ) . "' />";
	}
	function dp_plugin_setting_lijstpagina() {
		$options = get_option( 'dp_example_plugin_options' );
		echo "<input id='dp_plugin_roles_id' name='dp_example_plugin_options[lijstpagina]' type='text' value='" . esc_attr( $options['lijstpagina'] ) . "' />";
	}
?>
