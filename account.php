<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Online Examiner</title>
  <link rel="stylesheet" href="css/bootstrap.min.css" />
  <link rel="stylesheet" href="css/bootstrap-theme.min.css" />
  <link rel="stylesheet" href="css/main.css" />
  <link rel="stylesheet" href="css/font.css" />
  <link href="https://fonts.googleapis.com/css?family=Roboto:400,700,300" rel="stylesheet" />
  <script src="js/jquery.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <style>
    /* Timer progress bar container */
    #timerContainer {
      width: 100%;
      background-color: #ddd;
      border-radius: 25px;
      margin: 10px 0;
      height: 25px;
    }
    /* Timer progress bar itself */
    #timerBar {
      height: 100%;
      width: 100%;
      background-color: #5cb85c;
      border-radius: 25px;
      transition: width 1s linear;
    }
  </style>
</head>
<body>
<?php
include_once 'dbConnection.php';
session_start();

if (!isset($_SESSION['email'])) {
  header("Location: index.php");
  exit();
}

$email = $_SESSION['email'];
$name = $_SESSION['name'];

if (isset($_GET['w'])) {
  echo '<script>alert("' . htmlspecialchars($_GET['w']) . '");</script>';
}
?>

<div class="header">
  <div class="row" style="background-color:#f4511e;">
    <div class="col-lg-6">
      <span class="logo"></span>
    </div>
    <div class="col-md-4 col-md-offset-2">
      <span class="pull-right top title1">
        <span class="log1">
          <span class="glyphicon glyphicon-user" aria-hidden="true"></span>&nbsp;&nbsp;Welcome,
        </span>
        <a href="account.php?q=1" class="log log1"> <?php echo htmlspecialchars($name); ?> </a>
        &nbsp;|&nbsp;
        <a href="logout.php?q=account.php" class="log">
          <span class="glyphicon glyphicon-log-out" aria-hidden="true"></span>&nbsp;Signout
        </a>
      </span>
    </div>
  </div>
</div>

<div class="bg">
  <nav class="navbar navbar-default title1">
    <div class="container-fluid">
      <div class="navbar-header">
        <button
          type="button"
          class="navbar-toggle collapsed"
          data-toggle="collapse"
          data-target="#navbar"
        >
          <span class="sr-only">Toggle navigation</span>
          <span class="icon-bar"></span><span class="icon-bar"></span
          ><span class="icon-bar"></span>
        </button>
        <a class="navbar-brand" href="account.php?q=1"><b>Dashboard - Student</b></a>
      </div>
      <div class="collapse navbar-collapse" id="navbar">
        <ul class="nav navbar-nav">
          <li class="<?php echo (@$_GET['q'] == 1) ? 'active' : ''; ?>">
            <a href="account.php?q=1">
              <span class="glyphicon glyphicon-home"></span>&nbsp;Home
            </a>
          </li>
          <li class="<?php echo (@$_GET['q'] == 2) ? 'active' : ''; ?>">
            <a href="account.php?q=2">
              <span class="glyphicon glyphicon-list-alt"></span>&nbsp;History
            </a>
          </li>
          <li class="<?php echo (@$_GET['q'] == 3) ? 'active' : ''; ?>">
            <a href="account.php?q=3">
              <span class="glyphicon glyphicon-stats"></span>&nbsp;Ranking
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <div class="container">
    <div class="row">
      <div class="col-md-12">

<?php
// Home view (Quiz List)
if (@$_GET['q'] == 1) {
  $result = mysqli_query($con, "SELECT * FROM quiz ORDER BY date DESC") or die('Error');
  echo '<div class="panel"><table class="table table-striped title1">
  <tr style="color:black">
    <th>S.N.</th><th>Topic</th><th>Total Questions</th><th>Marks</th>
    <th>Positive</th><th>Negative</th><th>Time Limit</th><th></th><th></th>
  </tr>';
  $c = 1;
  while ($row = mysqli_fetch_array($result)) {
    $eid = $row['eid'];
    $title = $row['title'];
    $total = $row['total'];
    $sahi = $row['sahi'];
    $wrong = $row['wrong'];
    $time = $row['time'];
    $q12 = mysqli_query($con, "SELECT score FROM history WHERE eid='$eid' AND email='$email'");
    $rowcount = mysqli_num_rows($q12);
    if ($rowcount == 0) {
      echo "<tr><td>$c</td><td>$title</td><td>$total</td><td>" . ($sahi * $total) . "</td><td>$sahi</td><td>$wrong</td><td>$time min</td>
      <td><a title='Open quiz description' href='account.php?q=1&fid=$eid'><b><span class='glyphicon glyphicon-folder-open'></span></b></a></td>
      <td><a href='account.php?q=quiz&step=2&eid=$eid&n=1&t=$total' class='btn btn-success'><span class='glyphicon glyphicon-new-window'></span>&nbsp;<b>Start</b></a></td></tr>";
    } else {
      echo "<tr style='color:#99cc32'><td>$c</td><td>$title <span title='Quiz already taken' class='glyphicon glyphicon-ok'></span></td><td>$total</td><td>" . ($sahi * $total) . "</td><td>$sahi</td><td>$wrong</td><td>$time min</td><td></td><td></td></tr>";
    }
    $c++;
  }
  echo '</table></div>';
}

// Quiz description view
if (@$_GET['fid']) {
  $eid = $_GET['fid'];
  $result = mysqli_query($con, "SELECT * FROM quiz WHERE eid='$eid'") or die('Error');
  while ($row = mysqli_fetch_array($result)) {
    $title = $row['title'];
    $date = date("d-m-Y", strtotime($row['date']));
    $intro = $row['intro'];
    echo "<div class='panel'><a href='update.php?q1=2'><b><span class='glyphicon glyphicon-level-up'></span></b></a>
    <h2 class='text-center'><b>$title</b></h2>
    <div class='well'>$intro<br><b>Date:</b> $date</div></div>";
  }
}

// Quiz question display with fixed 60 sec timer per question
if (@$_GET['q'] == 'quiz' && @$_GET['step'] == 2) {
  $eid = $_GET['eid'];
  $sn = intval($_GET['n']);
  $total = intval($_GET['t']);
  
  // Fixed 60 seconds per question
  $perQuestionTimeSeconds = 60;

  // Fetch question
  $q = mysqli_query($con, "SELECT * FROM questions WHERE eid='$eid' AND sn='$sn'") or die('Error');
  if (mysqli_num_rows($q) == 0) {
    echo "<div class='alert alert-danger'>Question not found.</div>";
  } else {
    $row = mysqli_fetch_array($q);
    $qns = $row['qns'];
    $qid = $row['qid'];

    echo '<div class="panel" style="margin:5%">';
    echo "<b>Question $sn of $total:<br>$qns</b><br><br>";

    // Timer display
    echo '<div id="timerContainer"><div id="timerBar"></div></div>';
    echo '<div id="timerText" style="font-weight:bold; font-size:18px; margin-bottom:15px;">Time left: 60 sec</div>';

    // Fetch options
    $optionsQuery = mysqli_query($con, "SELECT * FROM options WHERE qid='$qid'") or die('Error');
    echo "<form id='quizForm' action='update.php?q=quiz&step=2&eid=$eid&n=$sn&t=$total&qid=$qid' method='POST' class='form-horizontal'>";
    while ($rowOpt = mysqli_fetch_array($optionsQuery)) {
      $option = htmlspecialchars($rowOpt['option']);
      $optionid = $rowOpt['optionid'];
      echo "<div class='radio'><label><input type='radio' name='ans' value='$optionid'> $option</label></div>";
    }
    echo "<br><button type='submit' class='btn btn-primary'><span class='glyphicon glyphicon-lock'></span>&nbsp;Submit</button></form>";

    // Beep sound element (hidden)
    echo '<audio id="beepSound" src="beep.mp3" preload="auto"></audio>';

    echo <<<EOT
<script>
  (function() {
    const totalTime = $perQuestionTimeSeconds;
    let timeLeft = totalTime;
    const timerBar = document.getElementById('timerBar');
    const timerText = document.getElementById('timerText');
    const beepSound = document.getElementById('beepSound');
    const form = document.getElementById('quizForm');

    // Update timer bar and text every second
    const timerInterval = setInterval(() => {
      timeLeft--;
      if (timeLeft < 0) {
        clearInterval(timerInterval);
        beepSound.play();
        // Auto-submit form when time runs out
        form.submit();
      } else {
        timerText.textContent = 'Time left: ' + timeLeft + ' sec';
        timerBar.style.width = (timeLeft / totalTime) * 100 + '%';
        // Change color near end
        if (timeLeft <= 10) {
          timerBar.style.backgroundColor = '#d9534f'; // red
        }
      }
    }, 1000);
  })();
</script>
EOT;

    echo '</div>';
  }
}

// Quiz result
if (@$_GET['q'] == 'result' && @$_GET['eid']) {
  $eid = $_GET['eid'];
  $q = mysqli_query($con, "SELECT * FROM history WHERE eid='$eid' AND email='$email'") or die('Error');
  echo '<div class="panel"><h1 class="title text-center" style="color:#660033">Result</h1><table class="table table-striped title1">';
  while ($row = mysqli_fetch_array($q)) {
    echo "<tr style='color:#66CCFF'><td>Total Questions</td><td>{$row['level']}</td></tr>
    <tr style='color:#99cc32'><td>Right Answer</td><td>{$row['sahi']}</td></tr>
    <tr style='color:red'><td>Wrong Answer</td><td>{$row['wrong']}</td></tr>
    <tr style='color:#66CCFF'><td>Score</td><td>{$row['score']}</td></tr>";
  }
  $q2 = mysqli_query($con, "SELECT * FROM rank WHERE email='$email'") or die('Error');
  while ($row2 = mysqli_fetch_array($q2)) {
    echo "<tr style='color:#990000'><td>Overall Score</td><td>{$row2['score']}</td></tr>";
  }
  echo '</table></div>';
}

// History view
if (@$_GET['q'] == 2) {
  $q = mysqli_query($con, "SELECT * FROM history WHERE email='$email' ORDER BY date DESC") or die('Error');
  echo '<div class="panel title"><table class="table table-striped title1">';
  echo '<tr style="color:black"><th>S.N.</th><th>Quiz</th><th>Questions Solved</th><th>Right</th><th>Wrong</th><th>Score</th></tr>';
  $c = 1;
  while ($row = mysqli_fetch_array($q)) {
    $eid = $row['eid'];
    $title = mysqli_fetch_assoc(mysqli_query($con, "SELECT title FROM quiz WHERE eid='$eid'"))['title'];
    echo "<tr><td>$c</td><td>$title</td><td>{$row['level']}</td><td>{$row['sahi']}</td><td>{$row['wrong']}</td><td>{$row['score']}</td></tr>";
    $c++;
  }
  echo '</table></div>';
}

// Ranking view
if (@$_GET['q'] == 3) {
  $q = mysqli_query($con, "SELECT * FROM rank ORDER BY score DESC") or die('Error');
  echo '<div class="panel title"><table class="table table-striped title1">';
  echo '<tr style="color:black"><th>Rank</th><th>Name</th><th>Gender</th><th>College</th><th>Score</th></tr>';
  $c = 1;
  while ($row = mysqli_fetch_array($q)) {
    $user = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM user WHERE email='{$row['email']}'"));
    echo "<tr><td style='color:#99cc32'><b>$c</b></td><td>{$user['name']}</td><td>{$user['gender']}</td><td>{$user['college']}</td><td>{$row['score']}</td></tr>";
    $c++;
  }
  echo '</table></div>';
}
?>

      </div>
    </div>
  </div>
</div>

</body>
</html>
