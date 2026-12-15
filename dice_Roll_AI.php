<?php
	// ============================================================
	// PART 1: GAME LOGIC (runs before any HTML is sent to the page)
	// ============================================================

	// Global variables
	$faceNamesSingular = array("one", "two", "three", "four", "five", "six");
	$faceNamesPlural = array("ones", "twos", "threes", "fours", "fives", "sixes");

	// Settings for the "number of rounds" choice
	$minRounds = 1;
	$maxRounds = 25;
	$defaultRounds = 15;

	// Checks if both dice match. Returns a sentence describing the roll
	// and sets $isDoubles to true or false (passed "by reference" with &)
	function checkForDoubles($die1, $die2, &$isDoubles) {
		global $faceNamesSingular;
		global $faceNamesPlural;

		if($die1 === $die2) {
			$isDoubles = true;
			return "Double " . $faceNamesPlural[$die1 - 1] . "!";
		} else {
			$isDoubles = false;
			return "A " . $faceNamesSingular[$die1 - 1] . " and a " . $faceNamesSingular[$die2 - 1] . ".";
		} // end of ELSE statement
	} // end of checkForDoubles()


	// Returns the nickname for a score (or an empty string if it has none)
	function getScoreText($score) {
		switch($score) {
			case 2:
				return "Snake eyes!";
			case 3:
				return "Loose deuce!";
			case 5:
				return "Fever five!";
			case 7:
				return "Natural!";
			case 9:
				return "Ninja!";
			case 11:
				return "Yo-leven!";
			case 12:
				return "Boxcars!";
			default:
				return "";
		} // end of SWITCH
	} // end of getScoreText()


	// Draws one die as HTML. A die is a box with 9 small spots inside it
	// (3 rows of 3). The CSS decides which spots are shown as pips
	// by looking at the number in data-face.
	function drawDie($number, $sideClass) {
		return "<div class=\"die $sideClass\" data-face=\"$number\" data-final=\"$number\">"
			. "<span></span><span></span><span></span>"
			. "<span></span><span></span><span></span>"
			. "<span></span><span></span><span></span>"
			. "</div>";
	} // end of drawDie()


	// Variables for the game
	$gameHasRun = false;
	$rounds = $defaultRounds;
	$results = array();      // Will hold one entry for every roll
	$doublesCount = 0;
	$totalScore = 0;
	$highScore = 0;

	// Only play the game if the "Roll the Dice" button was pressed
	if($_SERVER["REQUEST_METHOD"] === "POST") {
		$gameHasRun = true;

		// Get the number of rounds the player chose and keep it in a safe range
		$rounds = (int) $_POST["rounds"];
		if($rounds < $minRounds) {
			$rounds = $minRounds;
		}
		if($rounds > $maxRounds) {
			$rounds = $maxRounds;
		}

		$rollCount = 1;

		while($rollCount <= $rounds) {

			$die1 = rand(1, 6);
			$die2 = rand(1, 6);
			$score = $die1 + $die2;

			// Trigger our game mechanics
			$doubles = false;
			$rollText = checkForDoubles($die1, $die2, $doubles);
			$scoreText = getScoreText($score);

			// Update our running totals before we loop
			if($doubles === true) {
				++$doublesCount;
			}
			$totalScore = $totalScore + $score;
			if($score > $highScore) {
				$highScore = $score;
			}

			// Save everything about this roll so the HTML below can show it
			$results[] = array(
				"round" => $rollCount,
				"die1" => $die1,
				"die2" => $die2,
				"score" => $score,
				"rollText" => $rollText,
				"scoreText" => $scoreText,
				"doubles" => $doubles
			);

			// Now update the loop control variable
			++$rollCount;
		}
	}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Dice Roll Game</title>

	<style>
		/* ---------- Casino colors (change these to re-theme the page) ----------
		   Felt green: #0b5d3b   Dark green: #063d27
		   Gold:       #d4af37   Casino red: #b01e28
		   Ivory:      #f8f4e8   Near black: #1a1a1a
		------------------------------------------------------------------------ */

		body {
			background-color: #063d27;
			color: #f8f4e8;
			font-family: Georgia, "Times New Roman", serif;
			margin: 0;
			padding: 20px;
			line-height: 1.5;
		}

		/* The main "card table" area in the middle of the page */
		.table {
			max-width: 700px;
			margin: 0 auto;
			padding: 30px;
			background-color: #0b5d3b;
			border: 6px solid #d4af37;
			border-radius: 20px;
		}

		h1 {
			color: #d4af37;
			text-align: center;
			font-size: 2.2em;
			margin-top: 0;
		}

		h2 {
			color: #d4af37;
			text-align: center;
		}

		.intro {
			text-align: center;
			font-size: 1.1em;
		}

		/* ---------- The form (rounds picker + button) ---------- */
		.controls {
			background-color: #063d27;
			border: 2px solid #d4af37;
			border-radius: 12px;
			padding: 20px;
			text-align: center;
		}

		label {
			font-size: 1.1em;
			margin-right: 10px;
		}

		select {
			font-size: 1.1em;
			padding: 8px;
			border: 2px solid #d4af37;
			border-radius: 6px;
			background-color: #f8f4e8;
			color: #1a1a1a;
		}

		button {
			display: block;
			margin: 20px auto 0 auto;
			padding: 14px 40px;
			font-size: 1.3em;
			font-weight: bold;
			font-family: Georgia, "Times New Roman", serif;
			color: #f8f4e8;
			background-color: #b01e28;
			border: 3px solid #d4af37;
			border-radius: 50px;
			cursor: pointer;
		}

		/* Changes the button color when the mouse is over it */
		button:hover {
			background-color: #d4262f;
		}

		/* Shows a clear outline when using the keyboard (good for accessibility) */
		button:focus, select:focus {
			outline: 3px solid #f8f4e8;
			outline-offset: 3px;
		}

		/* ---------- Summary box ---------- */
		.summary {
			background-color: #1a1a1a;
			border: 3px solid #d4af37;
			border-radius: 12px;
			padding: 10px 20px 20px 20px;
			margin-top: 25px;
			text-align: center;
		}

		.summary-numbers {
			display: flex;
			justify-content: space-around;
			flex-wrap: wrap;
		}

		.summary-item {
			margin: 10px;
		}

		.big-number {
			display: block;
			color: #d4af37;
			font-size: 2.2em;
			font-weight: bold;
		}

		/* ---------- One card for every round ---------- */
		.round {
			background-color: #f8f4e8;
			color: #1a1a1a;
			border-radius: 12px;
			border-left: 10px solid #1a1a1a;
			padding: 10px 20px;
			margin-top: 15px;
			display: flex;
			align-items: center;
			gap: 20px;
		}

		/* Rounds with doubles get a gold stripe so they stand out */
		.round.doubles {
			border-left-color: #d4af37;
			background-color: #fff3c4;
		}

		/* The dark green "tray" the dice roll on */
		.tray {
			background-color: #0b5d3b;
			border: 3px solid #d4af37;
			border-radius: 12px;
			padding: 15px 18px;
			display: flex;
			gap: 16px;
		}

		/* ---------- The dice ----------
		   Each die is a red square with a 3 x 3 grid inside it.
		   The grid has 9 spots, numbered like this:
		       1 2 3
		       4 5 6
		       7 8 9
		   The rules further down turn on the spots we need for each number. */
		.die {
			width: 64px;
			height: 64px;
			padding: 9px;
			box-sizing: border-box;
			display: grid;
			grid-template-columns: repeat(3, 1fr);
			grid-template-rows: repeat(3, 1fr);
			background: linear-gradient(135deg, #e0313b, #8f1119);
			border-radius: 12px;
			box-shadow: inset 0 3px 3px #ff7a82,
			            inset 0 -4px 4px #5c0a10,
			            0 6px 8px #000000;
		}

		/* Every spot starts out invisible */
		.die span {
			border-radius: 50%;
			margin: 2px;
		}

		/* Spots that are turned on look like white pips */
		.die[data-face="1"] span:nth-child(5),
		.die[data-face="2"] span:nth-child(1), .die[data-face="2"] span:nth-child(9),
		.die[data-face="3"] span:nth-child(1), .die[data-face="3"] span:nth-child(5), .die[data-face="3"] span:nth-child(9),
		.die[data-face="4"] span:nth-child(1), .die[data-face="4"] span:nth-child(3), .die[data-face="4"] span:nth-child(7), .die[data-face="4"] span:nth-child(9),
		.die[data-face="5"] span:nth-child(1), .die[data-face="5"] span:nth-child(3), .die[data-face="5"] span:nth-child(5), .die[data-face="5"] span:nth-child(7), .die[data-face="5"] span:nth-child(9),
		.die[data-face="6"] span:nth-child(1), .die[data-face="6"] span:nth-child(3), .die[data-face="6"] span:nth-child(4), .die[data-face="6"] span:nth-child(6), .die[data-face="6"] span:nth-child(7), .die[data-face="6"] span:nth-child(9) {
			background: radial-gradient(circle at 35% 35%, #ffffff, #e6dfcc);
			box-shadow: inset 0 -2px 2px #b8ae90;
		}

		/* ---------- Text inside each round ----------
		   Four kinds of text, each styled differently so you can scan quickly:
		   1. Round number: small, gray, sans-serif
		   2. Score: very large, bold number
		   3. What was rolled: italic
		   4. Nickname: a red badge */
		.details p {
			margin: 0;
		}

		.round-number {
			font-family: Arial, Helvetica, sans-serif;
			font-size: 0.85em;
			font-weight: bold;
			letter-spacing: 2px;
			color: #7a7466;
		}

		.score {
			font-size: 1.1em;
			font-weight: bold;
		}

		.score-number {
			font-size: 2.6em;
			line-height: 1.1;
			color: #1a1a1a;
		}

		.rolled {
			font-style: italic;
			font-size: 1.05em;
			color: #3d3a33;
		}

		.nickname {
			display: inline-block;
			margin-top: 6px;
			padding: 3px 14px;
			font-family: Arial, Helvetica, sans-serif;
			font-size: 0.95em;
			font-weight: bold;
			color: #f8f4e8;
			background-color: #b01e28;
			border: 2px solid #d4af37;
			border-radius: 20px;
		}

		/* ---------- Animations ----------
		   Each animation uses var(--delay), a number of seconds set by PHP
		   for each round. Later rounds have a longer delay, so the rounds
		   play one after another. "both" keeps the starting look while waiting. */

		/* Each card slides up into place */
		@keyframes slideIn {
			from { opacity: 0; transform: translateY(30px); }
			to   { opacity: 1; transform: translateY(0); }
		}

		/* The left die bounces down and spins */
		@keyframes tumbleLeft {
			0%   { opacity: 0; transform: translateY(-80px) rotate(0deg) scale(1.4); }
			30%  { opacity: 1; transform: translateY(0) rotate(300deg) scale(1); }
			50%  { transform: translateY(-35px) rotate(480deg); }
			70%  { transform: translateY(0) rotate(640deg); }
			85%  { transform: translateY(-10px) rotate(700deg); }
			100% { transform: translateY(0) rotate(720deg); }
		}

		/* The right die spins the opposite way */
		@keyframes tumbleRight {
			0%   { opacity: 0; transform: translateY(-80px) rotate(0deg) scale(1.4); }
			30%  { opacity: 1; transform: translateY(0) rotate(-300deg) scale(1); }
			50%  { transform: translateY(-35px) rotate(-480deg); }
			70%  { transform: translateY(0) rotate(-640deg); }
			85%  { transform: translateY(-10px) rotate(-700deg); }
			100% { transform: translateY(0) rotate(-720deg); }
		}

		/* Text fades in after the dice have landed */
		@keyframes fadeIn {
			from { opacity: 0; }
			to   { opacity: 1; }
		}

		/* Doubles cards flash gold */
		@keyframes goldGlow {
			0%   { box-shadow: 0 0 0 0 #d4af37; }
			50%  { box-shadow: 0 0 25px 8px #d4af37; }
			100% { box-shadow: 0 0 0 0 #d4af37; }
		}

		.round {
			animation: slideIn 0.4s ease-out var(--delay) both;
		}

		.round.doubles {
			animation: slideIn 0.4s ease-out var(--delay) both,
			           goldGlow 0.8s ease-in-out calc(var(--delay) + 0.9s) 2;
		}

		.die-left {
			animation: tumbleLeft 0.9s ease-out var(--delay) both;
		}

		.die-right {
			animation: tumbleRight 0.9s ease-out var(--delay) both;
		}

		.details {
			animation: fadeIn 0.4s ease-out calc(var(--delay) + 0.9s) both;
		}

		.summary {
			animation: slideIn 0.5s ease-out var(--delay) both;
		}

		/* If the player's device is set to reduce motion, turn animations off */
		@media (prefers-reduced-motion: reduce) {
			.round, .die, .details, .summary {
				animation: none !important;
			}
		}

		/* ---------- Small screens (phones) ---------- */
		@media (max-width: 500px) {
			.table {
				padding: 15px;
			}
			.round {
				flex-direction: column;
				text-align: center;
				gap: 5px;
			}
		}
	</style>
</head>
<body>
	<div class="table">
		<h1>Let's Roll Some Dice!</h1>
		<p class="intro">Pick how many rounds you want to play, then roll the dice.</p>

		<!-- The form sends the player's choice back to this same page -->
		<form class="controls" method="post" action="">
			<label for="rounds">Number of rounds:</label>
			<select name="rounds" id="rounds">
				<?php
					// Build the dropdown choices using a loop.
					// The "selected" word keeps the player's last choice highlighted.
					for($i = $minRounds; $i <= $maxRounds; $i++) {
						$selected = "";
						if($i === $rounds) {
							$selected = "selected";
						}
						echo "<option value=\"$i\" $selected>$i</option>";
					}
				?>
			</select>

			<button type="submit">Roll Dice</button>
		</form>

		<?php if($gameHasRun) { ?>

			<?php
				// Each round starts a little after the one before it.
				// This is the number of seconds between rounds.
				$secondsBetweenRounds = 0.6;

				// The summary appears after the last round has finished rolling
				$summaryDelay = ($rounds - 1) * $secondsBetweenRounds + 1.6;
			?>

			<!-- One card for each round -->
			<?php foreach($results as $roll) { ?>

				<?php
					// Add the "doubles" style to the card when doubles were rolled
					$cardClass = "round";
					if($roll["doubles"] === true) {
						$cardClass = "round doubles";
					}

					// How many seconds to wait before this round starts rolling
					$delay = ($roll["round"] - 1) * $secondsBetweenRounds;
				?>

				<!-- "--delay" is a CSS variable. The CSS below uses it to time the animations -->
				<div class="<?php echo $cardClass; ?>" style="--delay: <?php echo $delay; ?>s" data-delay="<?php echo $delay * 1000; ?>">
					<div class="tray">
						<?php
							echo drawDie($roll["die1"], "die-left");
							echo drawDie($roll["die2"], "die-right");
						?>
					</div>
					<div class="details">
						<p class="round-number">Round <?php echo $roll["round"]; ?></p>
						<p class="score"><span class="score-number"><?php echo $roll["score"]; ?></span> points</p>
						<p class="rolled"><?php echo $roll["rollText"]; ?></p>
						<?php
							// Only show a nickname if this score has one
							if($roll["scoreText"] !== "") {
								echo "<p class=\"nickname\">", $roll["scoreText"], "</p>";
							}
						?>
					</div>
				</div>

			<?php } // end of FOREACH ?>

			<!-- Final summary (appears after the last roll) -->
			<div class="summary" id="summary" style="--delay: <?php echo $summaryDelay; ?>s">
				<h2>Doubles occurred on <?php echo $doublesCount; ?> of your <?php echo $rounds; ?> rolls.</h2>
				<div class="summary-numbers">
					<div class="summary-item">
						<span class="big-number"><?php echo $totalScore; ?></span>
						Total points
					</div>
					<div class="summary-item">
						<span class="big-number"><?php echo $highScore; ?></span>
						Best roll
					</div>
					<div class="summary-item">
						<span class="big-number"><?php echo round($totalScore / $rounds, 1); ?></span>
						Average roll
					</div>
				</div>
			</div>

			<script>
				// This small script makes the dice flicker through random faces
				// before landing on the real number, just like a real roll.

				// If the player prefers no motion, we skip the flicker
				var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

				if (!reduceMotion) {
					var rounds = document.querySelectorAll(".round");

					rounds.forEach(function(round) {
						var delay = Number(round.dataset.delay);
						var dice = round.querySelectorAll(".die");

						// Wait until it is this round's turn
						setTimeout(function() {

							// Scroll so the player can watch the roll happen
							round.scrollIntoView({ behavior: "smooth", block: "center" });

							// Change the faces every 70 milliseconds...
							var flicker = setInterval(function() {
								dice.forEach(function(die) {
									die.dataset.face = Math.floor(Math.random() * 6) + 1;
								});
							}, 70);

							// ...then stop after 0.8 seconds and show the real numbers
							setTimeout(function() {
								clearInterval(flicker);
								dice.forEach(function(die) {
									die.dataset.face = die.dataset.final;
								});
							}, 800);

						}, delay);
					});

					// Scroll down to the summary once the last round is done
					var summaryDelay = Number(<?php echo $summaryDelay * 1000; ?>);
					setTimeout(function() {
						document.getElementById("summary").scrollIntoView({ behavior: "smooth", block: "center" });
					}, summaryDelay);
				}
			</script>

		<?php } // end of IF the game has run ?>
	</div>
</body>
</html>
