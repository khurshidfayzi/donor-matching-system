<?php
// includes/charts.php
// Small helper functions that DRAW CHARTS as SVG pictures, using only PHP.
// No internet, no library, no download needed.
//
//   chart_bars_line(...)  -> bars (money) + an optional line (a count)
//   chart_pie(...)        -> a pie chart with a legend
//
// Each function RETURNS the HTML of the chart. The page prints it with echo.

// Colours that match the website (dark green + gold) and a few extra ones
$CHART_COLORS = ['#1e3a66', '#e0b43c', '#4fb39a', '#e05d5d', '#8e6bbf', '#3a86c8', '#f08c3a', '#7a8c84'];

// ---------------------------------------------------------------
// A "nice" top value for an axis: 44000 -> 50000, 7 -> 10, 3 -> 5
// ---------------------------------------------------------------
function chart_nice_max($value, $is_count = false) {
  if ($value <= 0) { return $is_count ? 5 : 1000; }

  if ($is_count) {
    // counts: a multiple of 5, so each of the 5 steps is a whole number
    return max(5, (int)ceil($value / 5) * 5);
  }

  $power = pow(10, floor(log10($value)));
  foreach ([1, 2, 2.5, 5, 10] as $m) {
    if ($value <= $m * $power) { return $m * $power; }
  }
  return 10 * $power;
}

// Short money text for the axis: 44000 -> "$44k"
function chart_short_money($value) {
  if ($value >= 1000000) { return '$' . round($value / 1000000, 1) . 'M'; }
  if ($value >= 1000)    { return '$' . round($value / 1000, 1) . 'k'; }
  return '$' . round($value);
}

// ---------------------------------------------------------------
// BAR + LINE CHART
//   $labels     : the names under the bars, e.g. ['2024', '2025', '2026']
//   $bar_series : one or more bar groups, each: ['name' => ..., 'values' => [...], 'color' => ...]
//   $line       : (optional) ['name' => ..., 'values' => [...], 'color' => ...]  -> right axis
//   $options    : 'stacked'     => true  (bars on top of each other, e.g. Paid + Scheduled)
//                 'left_title'  => 'Amount ($)'
//                 'right_title' => 'Number of projects'
//                 'right_bars'  => true  (the LAST bar group uses the right axis: used for
//                                         "money + number of projects" side by side)
// ---------------------------------------------------------------
function chart_bars_line($labels, $bar_series, $line = null, $options = []) {
  $stacked     = !empty($options['stacked']);
  $right_bars  = !empty($options['right_bars']);
  $left_title  = $options['left_title']  ?? '';
  $right_title = $options['right_title'] ?? '';
  $has_right   = ($line !== null) || $right_bars;

  // Size of the drawing (it scales to the card width)
  $W = 640; $H = 320;
  $left = 70; $right = $has_right ? 60 : 24; $top = 24; $bottom = 46;
  $pw = $W - $left - $right;           // plot width
  $ph = $H - $top - $bottom;           // plot height
  $n  = max(1, count($labels));

  // Which bar groups use the left (money) axis and which the right (count) axis
  $left_series  = $bar_series;
  $right_series = [];
  if ($right_bars && count($bar_series) > 1) {
    $right_series = [array_pop($left_series)];
  }

  // Highest value on each axis
  $left_max_raw = 0;
  for ($i = 0; $i < $n; $i++) {
    if ($stacked) {
      $sum = 0;
      foreach ($left_series as $s) { $sum += $s['values'][$i] ?? 0; }
      $left_max_raw = max($left_max_raw, $sum);
    } else {
      foreach ($left_series as $s) { $left_max_raw = max($left_max_raw, $s['values'][$i] ?? 0); }
    }
  }
  $right_max_raw = 0;
  foreach ($right_series as $s) { foreach ($s['values'] as $v) { $right_max_raw = max($right_max_raw, $v); } }
  if ($line) { foreach ($line['values'] as $v) { $right_max_raw = max($right_max_raw, $v); } }

  $left_max  = chart_nice_max($left_max_raw);
  $right_max = chart_nice_max($right_max_raw, true);

  // Turns a value into a y position on the drawing
  $yL = function ($v) use ($top, $ph, $left_max)  { return $top + $ph - ($v / $left_max)  * $ph; };
  $yR = function ($v) use ($top, $ph, $right_max) { return $top + $ph - ($v / $right_max) * $ph; };

  $svg = '<svg class="chart-svg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img">';

  // 1. Grid lines and axis numbers (5 steps)
  for ($k = 0; $k <= 5; $k++) {
    $y = $top + $ph - ($k / 5) * $ph;
    $svg .= '<line x1="' . $left . '" y1="' . $y . '" x2="' . ($left + $pw) . '" y2="' . $y . '" class="chart-grid-line"/>';
    $svg .= '<text x="' . ($left - 8) . '" y="' . ($y + 4) . '" text-anchor="end" class="chart-axis-text">'
          . chart_short_money($left_max * $k / 5) . '</text>';
    if ($has_right) {
      $svg .= '<text x="' . ($left + $pw + 8) . '" y="' . ($y + 4) . '" class="chart-axis-text">'
            . round($right_max * $k / 5) . '</text>';
    }
  }

  // Axis titles
  if ($left_title !== '') {
    $svg .= '<text transform="translate(14,' . ($top + $ph / 2) . ') rotate(-90)" text-anchor="middle" class="chart-axis-title">'
          . htmlspecialchars($left_title) . '</text>';
  }
  if ($has_right && $right_title !== '') {
    $svg .= '<text transform="translate(' . ($W - 10) . ',' . ($top + $ph / 2) . ') rotate(90)" text-anchor="middle" class="chart-axis-title">'
          . htmlspecialchars($right_title) . '</text>';
  }

  // 2. The bars
  $group_w = $pw / $n;
  $all_bars = array_merge($left_series, $right_series);
  $per_group = $stacked ? (1 + count($right_series)) : count($all_bars);
  $bar_w = min(56, ($group_w * 0.62) / max(1, $per_group));

  for ($i = 0; $i < $n; $i++) {
    $gx = $left + $group_w * $i + ($group_w - $bar_w * $per_group) / 2;   // left edge of this group
    $slot = 0;

    if ($stacked) {
      // Bars on top of each other (e.g. Paid + Scheduled)
      $base = 0;
      foreach ($left_series as $s) {
        $v = $s['values'][$i] ?? 0;
        if ($v > 0) {
          $y1 = $yL($base + $v); $y0 = $yL($base);
          $svg .= '<rect x="' . $gx . '" y="' . $y1 . '" width="' . $bar_w . '" height="' . ($y0 - $y1) . '" fill="' . $s['color'] . '" rx="3">'
                . '<title>' . htmlspecialchars($labels[$i] . ' - ' . $s['name'] . ': $' . number_format($v)) . '</title></rect>';
        }
        $base += $v;
      }
      if ($base > 0) {
        $svg .= '<text x="' . ($gx + $bar_w / 2) . '" y="' . ($yL($base) - 6) . '" text-anchor="middle" class="chart-value-text">$' . number_format($base) . '</text>';
      }
      $slot = 1;
    } else {
      // Bars next to each other
      foreach ($left_series as $s) {
        $v = $s['values'][$i] ?? 0;
        $x = $gx + $bar_w * $slot;
        $y = $yL($v);
        $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . ($bar_w - 3) . '" height="' . ($top + $ph - $y) . '" fill="' . $s['color'] . '" rx="3">'
              . '<title>' . htmlspecialchars($labels[$i] . ' - ' . $s['name'] . ': $' . number_format($v)) . '</title></rect>';
        $svg .= '<text x="' . ($x + ($bar_w - 3) / 2) . '" y="' . ($y - 6) . '" text-anchor="middle" class="chart-value-text">' . chart_short_money($v) . '</text>';
        $slot++;
      }
    }

    // Bars that use the right axis (a count, e.g. number of projects)
    foreach ($right_series as $s) {
      $v = $s['values'][$i] ?? 0;
      $x = $gx + $bar_w * $slot;
      $y = $yR($v);
      $svg .= '<rect x="' . $x . '" y="' . $y . '" width="' . ($bar_w - 3) . '" height="' . ($top + $ph - $y) . '" fill="' . $s['color'] . '" rx="3">'
            . '<title>' . htmlspecialchars($labels[$i] . ' - ' . $s['name'] . ': ' . $v) . '</title></rect>';
      $svg .= '<text x="' . ($x + ($bar_w - 3) / 2) . '" y="' . ($y - 6) . '" text-anchor="middle" class="chart-value-text">' . $v . '</text>';
      $slot++;
    }

    // Label under the group
    $svg .= '<text x="' . ($left + $group_w * $i + $group_w / 2) . '" y="' . ($top + $ph + 20) . '" text-anchor="middle" class="chart-label-text">'
          . htmlspecialchars($labels[$i]) . '</text>';
  }

  // Bottom axis line
  $svg .= '<line x1="' . $left . '" y1="' . ($top + $ph) . '" x2="' . ($left + $pw) . '" y2="' . ($top + $ph) . '" class="chart-axis-line"/>';

  // 3. The line (right axis), with a dot and a number on each point.
  //    The dots sit just to the RIGHT of each bar, so they never hide the bar's number.
  if ($line) {
    $shift  = ($bar_w * $per_group) / 2 + 14;
    $points = [];
    for ($i = 0; $i < $n; $i++) {
      $points[] = ($left + $group_w * $i + $group_w / 2 + $shift) . ',' . $yR($line['values'][$i] ?? 0);
    }
    $svg .= '<polyline points="' . implode(' ', $points) . '" fill="none" stroke="' . $line['color'] . '" stroke-width="3"/>';
    for ($i = 0; $i < $n; $i++) {
      $v = $line['values'][$i] ?? 0;
      $x = $left + $group_w * $i + $group_w / 2 + $shift;
      $y = $yR($v);
      $svg .= '<circle cx="' . $x . '" cy="' . $y . '" r="6" fill="#ffffff" stroke="' . $line['color'] . '" stroke-width="3">'
            . '<title>' . htmlspecialchars($labels[$i] . ' - ' . $line['name'] . ': ' . $v) . '</title></circle>';
      $svg .= '<text x="' . ($x + 10) . '" y="' . ($y - 10) . '" class="chart-line-text" fill="' . $line['color'] . '">' . $v . '</text>';
    }
  }

  $svg .= '</svg>';

  // 4. Legend (the colour keys under the chart)
  $legend = '<div class="chart-legend">';
  foreach ($bar_series as $s) {
    $legend .= '<span><i class="legend-box" style="background:' . $s['color'] . ';"></i>' . htmlspecialchars($s['name']) . '</span>';
  }
  if ($line) {
    $legend .= '<span><i class="legend-line" style="background:' . $line['color'] . ';"></i>' . htmlspecialchars($line['name']) . '</span>';
  }
  $legend .= '</div>';

  if ($n == 0 || ($left_max_raw == 0 && $right_max_raw == 0)) {
    return '<p class="chart-empty">No data to show yet.</p>';
  }
  return '<div class="chart-box">' . $svg . $legend . '</div>';
}

// ---------------------------------------------------------------
// PIE CHART
//   $labels : ['2024', '2025', '2026']
//   $values : [29000, 41500, 14000]
//   $extra  : (optional) a short text per slice for the legend, e.g. ['3 projects', ...]
//   $money  : true = the values are money ($)
// ---------------------------------------------------------------
function chart_pie($labels, $values, $extra = [], $money = true) {
  global $CHART_COLORS;

  $total = array_sum($values);
  if ($total <= 0) {
    return '<p class="chart-empty">No data to show yet.</p>';
  }

  $cx = 150; $cy = 150; $r = 130;
  $svg = '<svg class="chart-svg chart-pie" viewBox="0 0 300 300" role="img">';

  $angle = -M_PI / 2;               // start at 12 o'clock
  foreach ($values as $i => $v) {
    if ($v <= 0) { continue; }
    $color   = $CHART_COLORS[$i % count($CHART_COLORS)];
    $share   = $v / $total;
    $percent = round($share * 100);
    $value_text = $money ? '$' . number_format($v) : number_format($v);
    $tip = htmlspecialchars($labels[$i] . ': ' . $value_text . ' (' . $percent . '%)');

    if ($share >= 0.9999) {
      // One slice = the whole circle
      $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="' . $color . '"><title>' . $tip . '</title></circle>';
      $mid = $angle;
    } else {
      $end = $angle + $share * 2 * M_PI;
      $x1 = $cx + $r * cos($angle); $y1 = $cy + $r * sin($angle);
      $x2 = $cx + $r * cos($end);   $y2 = $cy + $r * sin($end);
      $large = ($share > 0.5) ? 1 : 0;
      $svg .= '<path d="M ' . $cx . ' ' . $cy . ' L ' . $x1 . ' ' . $y1
            . ' A ' . $r . ' ' . $r . ' 0 ' . $large . ' 1 ' . $x2 . ' ' . $y2 . ' Z" fill="' . $color . '" stroke="#ffffff" stroke-width="2">'
            . '<title>' . $tip . '</title></path>';
      $mid = ($angle + $end) / 2;
      $angle = $end;
    }

    // Percentage inside the slice (only if the slice is big enough)
    if ($share >= 0.06) {
      $tx = $cx + $r * 0.62 * cos($mid);
      $ty = $cy + $r * 0.62 * sin($mid);
      $svg .= '<text x="' . $tx . '" y="' . ($ty + 5) . '" text-anchor="middle" class="chart-pie-text">' . $percent . '%</text>';
    }
  }
  $svg .= '</svg>';

  // Legend with value and percent
  $legend = '<div class="chart-legend chart-legend-list">';
  foreach ($values as $i => $v) {
    $color = $CHART_COLORS[$i % count($CHART_COLORS)];
    $value_text = $money ? '$' . number_format($v) : number_format($v);
    $legend .= '<span><i class="legend-box" style="background:' . $color . ';"></i>'
             . '<strong>' . htmlspecialchars($labels[$i]) . '</strong>&nbsp;' . $value_text
             . ' (' . round($v / $total * 100) . '%)'
             . (isset($extra[$i]) ? ' &middot; ' . htmlspecialchars($extra[$i]) : '')
             . '</span>';
  }
  $legend .= '</div>';

  return '<div class="chart-box chart-box-pie">' . $svg . $legend . '</div>';
}