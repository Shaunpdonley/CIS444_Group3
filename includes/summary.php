<?php
function recovery_summary($uid)
{
    $checkins=rows('SELECT date,behavior_occurred,craving_level FROM checkins WHERE user_id=? ORDER BY date',[$uid]);
    $longest=0;$run=0;$last=null;$sum=0;
    foreach($checkins as $record){
        $sum+=(int)$record['craving_level'];
        $consecutive=$last && (new DateTimeImmutable($last))->modify('+1 day')->format('Y-m-d')===$record['date'];
        $run=$record['behavior_occurred']==='no'?($consecutive?$run+1:1):0;
        $longest=max($longest,$run);$last=$record['date'];
    }
    $current=$last && $last>=date('Y-m-d',strtotime('-1 day'))?$run:0;
    $common=one('SELECT category,COUNT(*) AS total FROM triggers WHERE user_id=? GROUP BY category ORDER BY total DESC,category ASC LIMIT 1',[$uid]);
    return ['Check-Ins'=>count($checkins),'Current Streak'=>$current.' days','Longest Streak'=>$longest.' days','Average Craving'=>count($checkins)?round($sum/count($checkins),1).' / 5':'No check-ins','Most Logged Trigger'=>$common?$common['category']:'None recorded'];
}
function summary_cards($values)
{
    echo '<section class="database-grid" aria-label="Recovery summary">';
    foreach($values as $label=>$value)echo '<div class="database-panel"><h2>'.h($label).'</h2><p class="summary-number">'.h($value).'</p></div>';
    echo '</section>';
}
