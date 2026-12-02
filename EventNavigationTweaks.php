<?php
/**
 * Event Navigation Tweaks
 * 
 * Provides enhancements to navigation of events and arms on data entry forms, the "Add / Edit Records" page, the "Record Status Dashboard" page, and "Record Home" page.
 */
namespace MCRI\EventNavigationTweaks;

use ExternalModules\AbstractExternalModule;

class EventNavigationTweaks extends AbstractExternalModule
{
    const LAYOUT_ARMS_PER_ROW = 4;
    const CLASS_CURRENT = 'success';
    const CLASS_HAS_DATA = 'primary';
    const CLASS_NO_DATA = 'secondary';
    const ICON_CURRENT = '<i class="fa-solid fa-arrow-down"></i>';
    const ICON_HAS_DATA = '<i class="fa-solid fa-square-up-right"></i>';
    const ICON_NO_DATA = '<i class="fa-solid fa-plus"></i>';

        public function redcap_data_entry_form_top($project_id, $record, $instrument, $event_id, $group_id, $repeat_instance) {
                global $Proj, $lang;
                if (!\REDCap::isLongitudinal()) { return; }
                if( !$this->getProjectSetting('data-entry-form-event-nav') ) { return; }
                
                $popoverContent = $this->makeEventNavPopoverContent($instrument);
                
                foreach (array('west-event-nav','center-event-nav') as $id) {
                        echo '<button id="'.$id.'" type="button" class="ml-1 btn btn-xs btn-outline-dark" data-bs-toggle="popover" data-bs-content="'.$popoverContent.'"><i class="fas fa-arrows-alt-h event-nav-icon"></i> '.$lang['dataqueries_95'].'</button>'; // "Change"
                }

                ?>
                <style type="text/css">
                    #west-event-nav, #center-event-nav { display: none; }
                    .popover { max-width: 750px; width: 750px; }
                    .event-nav-hdr { border-bottom: 1px solid #888; }
                    .event-nav-row { border-top: 1px solid #ddd; }
                    .event-nav-row-current { background-color: #fafafa; }
                    .event-nav-icon:hover { color: white; }
                </style>
                <script type="text/javascript">
                    $(document).ready(function() {
                        var wnav = $('#west-event-nav');
                        $('#data-collection-menu span[data-rc-lang="bottom_23"]').parents('div:first').append(wnav); // "Event:"
                        wnav.show();
                        var cnav = $('#center-event-nav');
                        $('#contextMsg > div:eq(1) > span').append(cnav);
                        cnav.show();
                        $('[data-bs-toggle="popover"]').popover({
                            placement : 'bottom',
                            html : true,
                            title : 'Event Navigation: <a href="#" class="close p-1" data-dismiss="alert"><i class="fas fa-times"></i></a>'
                        });
                        $(document).on("click", ".popover .close" , function(){
                            $(this).parents(".popover").hide();//popover('hide');
                        });
                    });
                </script>
                <?php
        }
        
        public function redcap_every_page_top($project_id) {
                global $Proj;
                if (!$Proj->multiple_arms) { return; }
                if (PAGE==='DataEntry/record_home.php' && !isset($_GET['id'])) {
                        $this->includeAddEditRecordsPageContent();
                } else if (PAGE==='DataEntry/record_home.php' && isset($_GET['id'])) {
                        $this->includeRecordHomePageContent();
                } else if (PAGE==='DataEntry/record_status_dashboard.php' && !isset($_GET['id'])) {
                        $this->includeDashboardPageContent();
                }
        }
        
        protected function makeEventNavPopoverContent($currentInstrument='') {
                global $Proj, $lang;
                // read all form status values for current record
                $record = $this->escape($_GET['id']);
                $statusFields = array();
                
                $recordEvents = $this->getRecordEvents($record);
                $recordArms = array();
                $eventArmNum = array();
                
                foreach ($Proj->events as $armNum => $armAttr) {
                        // is record present in any of this arm's events?
                        if (count(array_intersect($recordEvents, array_keys($armAttr['events'])))> 0 ) {
                                $recordArms[] = $armNum;
                        }
                        foreach (array_keys($armAttr['events']) as $thisArmEvent) {
                                $eventArmNum[$thisArmEvent] = $armNum;
                        }
                }
                
                foreach (array_keys($Proj->forms) as $thisInstrument) {
                        $statusFields[] = $thisInstrument.'_complete';
                }
                $recordData = \REDCap::getData(array(
                    'return_format' => 'array',
                    'records' => $record,
                    'fields' => $statusFields
                ));
                
                $currentInstrumentName = \REDCap::getInstrumentNames($currentInstrument);
                
                $html = '<div class=\'container\'>';
                $html .= '<div class=\'row event-nav-hdr\'\'>';
                $html .= '<div class=\'col-6 font-weight-bold\'>'.$lang['global_10'].'</div>'; // "Event Name"
                $html .= '<div class=\'col-3 font-weight-bold\'>'.$lang['global_89'].' 1</div>'; // "Instrument"
                $html .= '<div class=\'col-3 font-weight-bold\'>'.\REDCap::escapeHtml($currentInstrumentName).'</div>';
                $html .= '</div>';
                
                foreach ($Proj->events as $thisArmNum => $thisArmAttr) {

                        if (!in_array($thisArmNum, $recordArms)) { continue; } // skip events in arms where record does not exist
                        
                        foreach (array_keys($thisArmAttr['events']) as $eventId) {
                                $eventData = (is_array($recordData[$record][$eventId])) ? $recordData[$record][$eventId] : array();
                                $eventFirstInstrument = $Proj->eventsForms[$eventId][0];
                                $eventFirstInstrumentStatus = (is_array($eventData) && array_key_exists($eventFirstInstrument.'_complete', $eventData)) ? $eventData[$eventFirstInstrument.'_complete'] : '';
                                $currentInstrumentStatus = (is_array($eventData) && array_key_exists($currentInstrument.'_complete', $eventData)) ? $eventData[$currentInstrument.'_complete'] : '';

                                $html .= $this->makeNavRow($record, $eventId, $eventFirstInstrument, $eventFirstInstrumentStatus, $currentInstrument, $currentInstrumentStatus);
                        }
                }
                
                $html .= '</div>';
                
                return \REDCap::filterHtml($html);

        }

        protected function makeNavRow($record, $eventId, $eventFirstInstrument, $eventFirstInstrumentStatus, $currentInstrument, $currentInstrumentStatus) {
                global $Proj;
                $eventName = \REDCap::getEventNames(false, true, $eventId);
                $formName = \REDCap::getInstrumentNames($currentInstrument);

                $linkFirst = $this->getStatusIconLink($record, $eventId, $eventFirstInstrument, $eventFirstInstrumentStatus);
                if (is_array($Proj->eventsForms[$eventId]) && in_array($currentInstrument, $Proj->eventsForms[$eventId])) {
                        $linkCurrent = $this->getStatusIconLink($record, $eventId, $currentInstrument, $currentInstrumentStatus);
                } else {
                        $linkCurrent = '';
                }
                $currentEvent = ($eventId==$_GET['event_id']) ? 'event-nav-row-current' : '';
                
                $html = '<div class=\'row event-nav-row '.$currentEvent.'\'>';
                $html .= '<div class=\'col-6\'>'.\REDCap::escapeHtml($eventName).'</div>';
                $html .= '<div class=\'col-3\'>'.$linkFirst.'</div>';
                $html .= '<div class=\'col-3\'>'.$linkCurrent.'</div>';
                $html .= '</div>';
                return \REDCap::filterHtml($html);
        }
        
        protected function getStatusIconLink($record, $eventId, $instrument, $statusValue) {
                switch ($statusValue) {
                    case '2':
                        $title = 'Complete';
                        $circle = 'circle_green';
                        break;
                    case '1':
                        $title = 'Unverified';
                        $circle = 'circle_yellow';
                        break;
                    case '0':
                        // is really "incomplete" or actually "no data saved"?
                        $redcap_data = method_exists('\REDCap', 'getDataTable') ? \REDCap::getDataTable($this->getProjectId()) : "redcap_data"; 
                        $sql = "select `value` from $redcap_data where project_id=? and record=? and event_id=? and field_name=? and coalesce(instance, '1')=1 and `value`='0'";
                        $q = $this->query($sql, [$this->getProjectId(), $record, $eventId, $instrument.'_complete']);
                        $circle = ($q->num_rows) ? 'circle_red' : 'circle_gray';
                        break;
                    default:
                        $title = 'Incomplete';
                        $circle = 'circle_gray';
                        break;
                }
                $html = "<a title='$title' href='".APP_PATH_WEBROOT."DataEntry/index.php?pid=".PROJECT_ID."&page=$instrument&id=$record&event_id=$eventId'><img src='".APP_PATH_IMAGES."$circle.png' style='height:16px;width:16px;'></a>";
                return \REDCap::filterHtml($html);
        }
        
        /**
         * Multi-Arm Projects Add/Edit Records page
         * - Check module setting making first arm primary.
         * - When so, change "Add new record button" (or text field) to always point to first arm
         */
        protected function includeAddEditRecordsPageContent() {
            global $Proj, $lang, $user_rights;
            if( !$this->getProjectSetting('primary-arm') ) { return; }
            
            // if user cannot create records then no change
            if (!isset($user_rights) || $user_rights['record_create']!=1) return;

            if (!$Proj->multiple_arms) return;

            // tweak the "add" button or text box
            $firstArmName = \REDCap::filterHtml($Proj->firstArmName);
            $firstArmNum = intval($Proj->firstArmNum);
            $add_text = \RCView::tt('data_entry_46'); // "Add new record for the arm selected above" -> "Add new record - Arm 1: Base"
            $arm_text = \RCView::tt('global_08');
            $input_label = "$arm_text $firstArmNum: $firstArmName";
            $btn_label = "$add_text - $input_label";
            $auto_inc = intval($Proj->project['auto_inc_set']);
            if (!$auto_inc) {
                ?><style type="text/css">#arm_name_newid { display: none; }</style><?php
            }
            ?>
            <script type="text/javascript">
                // Event Navigation Tweaks
                $(document).ready(function() {
                    const auto_inc = <?= $auto_inc ?>;
                    const firstArm = <?= $firstArmNum ?>;
                    if (auto_inc) {
                        // auto-numbered records - "+ Add new" button
                        // change "+ Add new record for the arm selected above" to "+ Add new record - Arm 1: Base"
                        const newLbl = '<?= \js_escape($btn_label) ?>';
                        const addBtn = $('span[data-rc-lang="data_entry_533"]').parent('button');
                        $('span[data-rc-lang="data_entry_533"]').replaceWith(newLbl)
                        $(addBtn).remove('click');
                        $(addBtn).removeAttr('onclick');
                        $(addBtn).on('click', function(){
                            window.location.href=app_path_webroot+page+'?pid='+pid+'&id=1&auto=1&arm='+firstArm;return false;
                        });

                    } else {
                        // manual record id - text entry
                        // force selection of first arm once the select is written to the page 
                        $('#inputString').after(' <span><?= $input_label ?></span>');
                        setInterval(function() {
                            if ($('#arm_name_newid')) {
                                $('#arm_name_newid').val(firstArm).trigger('change');//.hide();
                            }
                        }, 100);
                    }
                });
            </script>
            <?php
        }
        
        /**
         * Multi-Arm Projects Record Stataus Dashboard page
         * - Hide record create input/buttons except on first arm.
         */
        protected function includeDashboardPageContent() {
                global $Proj, $lang;
                $currentArm = getArm();
                if( $this->getProjectSetting('primary-arm') &&
                    $currentArm != $Proj->firstArmNum ) {
                        // hide new record option if not first arm
                        ?>
                        <script type="text/javascript">
                            $(document).ready(function() {
                                var autonumbering = <?php echo $Proj->project['auto_inc_set'];?>;
                                if (autonumbering) {
                                    // hide "+Add new record for this arm" button
                                    $('button:contains("<?php echo js_escape($lang['data_entry_46']); ?>")').parent('div').hide();
                                } else {
                                    // hide input and "+Create" button
                                    $('#inputString').parent('div').hide();
                                }
                            });
                        </script>
                        <?php
                }
        }
        
        /**
         * Multi-Arm Projects Record Home page (with record selected)
         * - Suppress the "NOTICE: Record ID '?' exists in another arm." message
         * - Include arm navigation bar.
         */
        protected function includeRecordHomePageContent() {
                if( !$this->getProjectSetting('record-home-arm-nav') ) { return; }
                global $lang;
                $lang['grid_37'] .= '<span class="em-event-nav-hide-parent"></span>'; // inject this id so can reliably find parent p.red
                echo $this->makeArmNavBar();
                ?>
                <!-- Event Navigation Tweaks -->
                <style type="text/css">
                    p.red[style*="max-width:580px;"] { display: none !important; }
                    #armnav { display: none; margin: 0; max-width: 800px; }
                    #armnav .row { padding: 0.5em; }
                    #arm-nav-title { font-size: 125%; }
                    #arm-nav-legend { text-align: right; }
                </style>
                <script type="text/javascript">
                    $(document).ready(function() {
                        //$('p.red:not_contain(.em-event-nav-hide-parent)').show();
                        $('#armnav').detach().insertBefore('#record_display_name').show();
                    });
                </script>
                <?php
        }

    protected function makeArmNavBar() {
        global $Proj;
        $textArms = '<i class="fas fa-arrows-alt-h"></i> '.\RCView::tt('api_97');
        
        $legendCurrent = '<span class="badge badge-'.self::CLASS_CURRENT.' mx-1 px-2">Current Arm</span>';
        $legendData = '<span class="badge badge-'.self::CLASS_HAS_DATA.' mx-1 px-2">Arm Contains Data</span>';
        $legendNoData = '<span class="badge badge-'.self::CLASS_NO_DATA.' mx-1 px-2">No Data in Arm</span>';
        
        $armnav = '<div id="armnav" class="gray2 container">';
        $armnav .= '<div class="row">';
        $armnav .= '<div class="col-md-6" id="arm-nav-title">'.$textArms.'</div>';
        $armnav .= "<div class=\"col-md-6\" id=\"arm-nav-legend\">$legendCurrent $legendData $legendNoData</div>";
        $armnav .= '</div>';
        
        $arms_available = $this->armControl();

        $arms_per_row = self::LAYOUT_ARMS_PER_ROW;
        $col_class = 'col-md-'.intval(floor(12 / $arms_per_row));

        $layout = '';

        for ($a=0; $a<count($arms_available); $a++) {
            $new_row = ($a % $arms_per_row === 0);
            if ($new_row) {
                $layout .= ($a > 0) ? '</div>' : '';
                $layout .= '<div class="row">';
            }
            $layout .= "<div class=\"$col_class\">";

            $rec = $arms_available[$a]['record'];
            $arm = $arms_available[$a]['arm'];
            $class = $arms_available[$a]['class'];
            $layout .= $this->makeArmNavLink($rec, $arm, $class);

            $layout .= '</div>';
        }
        $layout .= '</div>';

        $armnav .= $layout . '</div>';
        return \REDCap::filterHtml($armnav);
    }
        
    /**
     * Get array of event ids that the current record has data for 
     * @return array Event ids that the current record has data for 
     */
    protected function getRecordEvents($record) {
        global $Proj;
        $recordData = \REDCap::getData(array(
            'return_format' => 'array',
            'records' => $record,
            'fields' => $Proj->table_pk
        ));
        
        $events = array();
        if (array_key_exists($record, $recordData)) {
            $events = array_keys($recordData[$record]);

            if (array_key_exists('repeat_instances', $events)) {
                $events_rpt = array_keys($recordData[$record]['repeat_instances']);
                $events = array_merge($events, $events_rpt);
                unset($events['repeat_instances']);
                $events = array_unique($events);
            }
        }
        return $events;
    }

    // get arms to show, with status info for links
    protected function armControl(): array
    {
        global $Proj;

        $pk_field = \REDCap::getRecordIdField();
        $primary_arm = $this->getProjectSetting('primary-arm');
        $always_arms_ids = $this->getProjectSetting('on-demand-arm-names') ?? array(0 => null); // array(0 => null) is default setting value
        $display_arms_fields = $this->getProjectSetting('display-arms') ?? array(0 => null);
        $display_arms_events = $this->getProjectSetting('corresponding-event') ?? array(0 => null);

        $display_arms_fields = (count($display_arms_fields)===1 && is_null($display_arms_fields[0])) ? array() : $display_arms_fields;
        $display_arms_events = (count($display_arms_events)===1 && is_null($display_arms_events[0])) ? array() : $display_arms_events;
        
        $currentArmNum = getArm();
        $record = $this->escape($_GET['id']);
        $recordEvents = $this->getRecordEvents($record);

        // if this is a new record and we're using the "primary-arm" option then show only primary arm
        if ($primary_arm && count($recordEvents)===0) {
            return array(
                array(
                    'record' => "$record",
                    'arm' => "$currentArmNum",
                    'class' => self::CLASS_CURRENT
                )
            );
        }

        // show arms where data present, or set to be always shown, or where calc indicates enabled
        $show_arms = array();
        foreach ($Proj->events as $arm_num => $arm_attrs) {
            $arm_id = $arm_attrs['id'];
            if (in_array($arm_id, $always_arms_ids)) {
                $show_arms[] = $arm_num;
            }
        }

        $allowed_arm_calc_data = \REDCap::getData(array(
            'return_format' => 'array',
            'records' => $record,
            'fields' => array_merge(array($pk_field), $display_arms_fields)
        ));

        foreach ($display_arms_fields as $idx => $calc_field) {
            $evt_id = (isset($display_arms_events[$idx])) ? $display_arms_events[$idx] : $Proj->firstEventId;
            if (isset($allowed_arm_calc_data[$record]) && isset($allowed_arm_calc_data[$record][$evt_id]) && isset($allowed_arm_calc_data[$record][$evt_id][$calc_field])) {
                $calc_result_string = $allowed_arm_calc_data[$record][$evt_id][$calc_field];
                $show_arms = array_merge($show_arms, explode(',',$calc_result_string));
            }            
        }

        $arm_links = array();
        foreach ($Proj->events as $arm_num => $arm_attrs) {
            $arm_id = $arm_attrs['id'];
            $arm_event_ids = array_keys($arm_attrs['events']);
            $has_data = count(array_intersect($arm_event_ids, $recordEvents));

            if ($has_data) {
                $arm_links[] = array(
                    'record' => "$record",
                    'arm' => "$arm_num",
                    'class' => ($currentArmNum == $arm_num) ? self::CLASS_CURRENT : self::CLASS_HAS_DATA
                );
            } else if (in_array($arm_num, $show_arms)) {
                $arm_links[] = array(
                    'record' => "$record",
                    'arm' => "$arm_num",
                    'class' => ($currentArmNum == $arm_num) ? self::CLASS_CURRENT : self::CLASS_NO_DATA
                );
            }
        }

        return $arm_links;
    }

    protected function makeArmNavLink(string $rec, string $arm, string $class): string {
        global $Proj;
        $textArm = \RCView::tt('global_08'); // "Arm"
        $disabled = '';
        $href = '#';

        if ($class == self::CLASS_CURRENT) {
            $disabled = ' disabled" aria-disabled="true';
            $icon = self::ICON_CURRENT;
        } else {
            $icon = ($class == self::CLASS_HAS_DATA) ? self::ICON_HAS_DATA : self::ICON_NO_DATA;
            $href = "./record_home.php?pid={$Proj->project_id}&arm=$arm&id=$rec";
        }
        
        $arm_name = $this->escape($Proj->events[$arm]['name']);
        $btn = "<a class=\"btn btn-sm btn-$class ent-arm-link $disabled\" href=\"$href\" style=\"color:white;\">";
        $btn .= "$icon $textArm $arm: $arm_name";
        $btn .= '</a>';

        return $btn;
    }
/*
        $params = [
            'return_format' => 'array',
            'records' => $record,
            'fields' => array($pk_field, $display_arms)
        ];

        $record_data = \REDCap::getData($params);

        foreach ($triggerField as $key => $placeholder) {
            $triggerFieldValues[$key] = $res[$record][$this->getProjectSetting('corresponding-event')[$key]][$triggerField[$key]];
        }

        $listOfArms = $this->genArmListBucket($Proj);

        foreach ($triggerFieldValues as $keyCond => $selectedValues) {
            $selectedArms = strpos($selectedValues, ',') === false ? array(0 => $selectedValues) : explode(",", $selectedValues);
            foreach ($Proj->events as $armNum => $armAttr) {
                // Add control to which arms are displayed
                if (in_array($armNum, $selectedArms) && $listOfArms[$armNum] == FALSE) {
                    // Flag Arm array as already being included in $armnav so it's not included a second time
                    $listOfArms[$armNum] = TRUE;

                    $breakAfterThis = false;

                    // is record present in any of this arm's events?
                    if (count(array_intersect($recordEvents, array_keys($armAttr['events']))) > 0) {
                        $btnClass = "btn-primaryrc";
                        $btnLbl = "$textView $textArm $armNum: {$armAttr['name']}";
                    } else {
                        $btnClass = "btn-success";
                        $btnLbl = "$textAdd $textArm $armNum: {$armAttr['name']}";

                        // if limiting record creation to first arm only
                        // and record does not yet exist in first arm
                        // then break after this loop iteration
                        if ($this->getProjectSetting('primary-arm') &&
                            $armNum == $Proj->firstArmNum) {
                            $breakAfterThis = true;
                        }
                    }

                    if ($armNum == $currentArmNum) {
                        $btnClass = 'btn-secondary disabled'; // button disabled for current arm
                        $btnLbl = "$textArm $armNum: {$armAttr['name']}";
                        $btnHref = '#';
                    } else {
                        $btnHref = "./record_home.php?pid={$Proj->project_id}&arm=$armNum&id=" . htmlspecialchars($record, ENT_QUOTES, 'UTF-8');
                    }

                    $btn = "<a class=\"btn $btnClass\" href=\"$btnHref\" style=\"color:white;margin: 5px\">";
                    $btn .= $btnLbl;
                    $btn .= '</a>';
                    $listOfArmsButtons[$armNum] = $btn;

                    if ($breakAfterThis) {
                        break;
                    }
                }
            }

            // Add the study arms configured as on-demand (that is, study arms available by default).
            $selectedArmsIDs = $this->getProjectSetting('on-demand-arm-names');
            foreach ($Proj->events as $armNum => $armAttr) {
                // Add control to which arms are displayed
                if (in_array($armAttr['id'], $selectedArmsIDs) && $listOfArms[$armNum] == FALSE) {
                    // Flag Arm array as already being included in $armnav so it's not included a second time
                    $listOfArms[$armNum] = true;

                    $breakAfterThis = false;

                    // is record present in any of this arm's events?
                    if (count(array_intersect($recordEvents, array_keys($armAttr['events']))) > 0) {
                        $btnClass = "btn-primaryrc";
                        $btnLbl = "$textView $textArm $armNum: {$armAttr['name']}";
                    } else {
                        $btnClass = "btn-success";
                        $btnLbl = "$textAdd $textArm $armNum: {$armAttr['name']}";

                        // if limiting record creation to first arm only
                        // and record does not yet exist in first arm
                        // then break after this loop iteration
                        if ($this->getProjectSetting('primary-arm') &&
                            $armNum == $Proj->firstArmNum) {
                            $breakAfterThis = true;
                        }
                    }

                    if ($armNum == $currentArmNum) {
                        $btnClass = 'btn-secondary disabled'; // button disabled for current arm
                        $btnLbl = "$textArm $armNum: {$armAttr['name']}";
                        $btnHref = '#';
                    } else {
                        $btnHref = "./record_home.php?pid={$Proj->project_id}&arm=$armNum&id=".$this->escape($record);
                    }

                    $btn = "<a class=\"btn $btnClass\" href=\"$btnHref\" style=\"color:white;margin: 5px\">";
                    $btn .= $btnLbl;
                    $btn .= '</a>';

                    $listOfArmsButtons[$armNum] = $btn;

                    if ($breakAfterThis) {
                        break;
                    }
                }
            }
        }

        if( !is_null($listOfArmsButtons)) {
            // Print sorted list of buttons into $armnav
            ksort($listOfArmsButtons);
            foreach ($listOfArmsButtons as $item => $buttonScript) {
                $armnav .= $buttonScript;
            }
        }

        return $armnav .= '</div></div></div>';
    }*/
}