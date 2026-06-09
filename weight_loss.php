<?php
include_once __DIR__."/../includes/database_functions.php";
$db_test = db::test_connection();
if (isset($db_test['error'])) {
    die("Database error: " . $db_test['error']);
}
?>

<!DOCTYPE HTML>
<html lang="en-US">
    <head>
        <meta charset="ISO-8859-1">
        <link rel="stylesheet" href="/styles/bootstrap.min.css" /> <!-- BOOTSTRAP -->
        <script src="/js/jquery.min.js"></script> <!-- JQUERY -->
        <script type="text/javascript" src="/js/loader.js"></script> <!-- GOOGLE CHARTS -->
        <link rel="stylesheet" href="/weight_loss/css/default.css" /> <!-- STYLES -->
        <link rel="shortcut icon" href="/weight_loss/images/favicon-weight-loss.png"> <!-- SHORTCUT ICON -->
        <title>Weight Loss Tracker</title>

        <script type="text/javascript">
            var $ = window.jQuery;
            var chartData;
            var weightLossChart;
            var fromSet = false;
            var from = '';
            var to = '';
            var weights = <?php include_once "scripts/get_all_weights.php"; ?>;
            var formattedWeights = JSON.parse(JSON.stringify(weights));  // Need to assign this way to avoid assigning by reference
            var startWeight = weights[0].weight;
            var currentWeight = weights[weights.length - 1].weight;
            var totalWeightLost = startWeight - currentWeight;
            var startDate = weights[0].date_added;
            var endDate = weights[weights.length - 1].date_added;
            var ajaxOptions = {
                url: '/weight_loss/scripts/insert_into_weight.php',
                method: 'POST',
                dataType: 'json',
                data: {},
                processData: false
            };

            // Change date_added formatting
            for (var i = 0; i < formattedWeights.length; i++) {
                formattedWeights[i].date_added = formattedWeights[i].date_added.split('-');
                formattedWeights[i].date_added[2] = formattedWeights[i].date_added[2].split(' ')[0];

                // Remove leading 0s on months
                if (formattedWeights[i].date_added[1].substring(0, 1) == '0') {
                    formattedWeights[i].date_added[1] = formattedWeights[i].date_added[1].substring(1, 2);
                }

                // Months start at 0 in JS, so we need to subtract 1
                formattedWeights[i].date_added[1] = (parseInt(formattedWeights[i].date_added[1]) - 1).toString();

                // Remove leading 0s on days
                if (formattedWeights[i].date_added[2].substring(0, 1) == '0') {
                    formattedWeights[i].date_added[2] = formattedWeights[i].date_added[2].substring(1, 2);
                }
            }

            $(document).ready(function () {
                // Set title text
                $('#weight-chart-header').text('Weight from ' + startDate.substring(0, 11) +
                        ' to ' + endDate.substring(0, 11));

                // Set total weight lost
                $('#total-weight-lost').text('Total weight lost: ' + totalWeightLost + ' lbs');

                // Current weight submit handler
                $('#update-weight-container form').submit(function (event) {
                    event.preventDefault();

                    if ($('input[name="weight"]').val() === '') {
                        $('<h4 class="post-error">').text('No weight entered!')
                                .insertAfter('input[name="weight"]');

                        setTimeout(function () {
                            $('h4.post-error').fadeOut(1000);
                        }, 1000);
                    } else if (isNaN($('input[name="weight"]').val())) {
                        $('<h4 class="post-error">').text('Weight entered is not an int!')
                                .insertAfter('input[name="weight"]');

                        setTimeout(function () {
                            $('h4.post-error').fadeOut(1000);
                        }, 1000);
                    } else {
                        ajaxOptions.data = JSON.stringify({'weight': $('input[name="weight"]').val()});
                        $.when($.ajax(ajaxOptions)).then(function (data) {
                            if (typeof data.error === 'undefined') {
                                $('<h4 class="post-success">').text('Weight successfully updated!')
                                        .insertAfter('input[name="weight"]');

                                setTimeout(function () {
                                    $('h4.post-success').fadeOut(1000);
                                }, 1000);
                            } else {
                                $('<h4 class="post-error">').text('Database error: ' + data.error)
                                        .insertAfter('input[name="weight"]');

                                setTimeout(function () {
                                    $('h4.post-error').fadeOut(1000);
                                }, 1000);
                            }
                        });
                    }
                });

                // Set the weight loss rates
                var totalDaysSinceDietStarted = new Date(formattedWeights[0].date_added[0],
                        formattedWeights[0].date_added[1],
                        formattedWeights[0].date_added[2]
                        );

                $('div.rate').each(function () {
                    var interval = $(this).attr('data-interval');
                    var intervalString = $(this).attr('data-interval-string');
                    var lbsLost = (totalWeightLost / (totalDaysSinceDietStarted / interval)).toString();
                    var index = lbsLost.match(/.*e-([0-9]*)/)[1];
                    var multiplier = lbsLost[index];
                    console.log(multiplier);
                    var rate = (parseFloat(lbsLost) * multiplier).toFixed(2);
                    $(this).text(rate + ' lbs / ' + intervalString);
                });

                // Make the chart
                google.charts.load("current", {packages: ["corechart"]});
                google.charts.setOnLoadCallback(drawCharts);
            });

            function drawCharts() {
                var data = [['Date', 'Weight(lbs)']];

                // Add all the weights
                for (var i = 0; i < weights.length; i++) {
                    data.push([weights[i].date_added.substring(0, 11), parseInt(weights[i].weight)]);
                }

                chartData = google.visualization.arrayToDataTable(data);

                var options = {
                    legend: 'none',
                    tooltip: {
                        text: 'value'
                    },
                    // is3D: true,
                    backgroundColor: 'transparent',
                    // lineWidth: 4,
                    // pointShape: 'polygon',
                };

                weightLossChart = new google.visualization.LineChart(document.getElementById('weight-loss-chart'));
                weightLossChart.draw(chartData, options);
                google.visualization.events.addListener(weightLossChart, 'select', clickHandler);
            }

            function clickHandler(event) {
                try {
                    var row = weightLossChart.getSelection()[0].row;
                    var col = weightLossChart.getSelection()[0].column;
                    var selectedDate = chartData.hc[row][0].Cf;
                    var selectedWeight = parseInt(chartData.hc[row][col].Cf);
                    console.log(selectedDate + ' ' + selectedWeight);
                    fromSet = (fromSet) ? false : true;
                    if (fromSet) {
                        from = selectedDate;
                    } else {
                        to = selectedDate;
                    }
                } catch (error) {
                    console.log(error.name + ': ' + error.message);
                }
            }

            Date.daysBetween = function (date1, date2) {   //Get 1 day in milliseconds   
                var one_day = 1000 * 60 * 60 * 24;  // Convert both dates to milliseconds
                var date1_ms = date1.getTime();
                var date2_ms = date2.getTime();  // Calculate the difference in milliseconds  
                var difference_ms = date2_ms - date1_ms;  // Convert back to days and return   

                return Math.round(difference_ms / one_day);
            }

            function round(value, decimals) {
                return Number(Math.round(value + 'e' + decimals) + 'e-' + decimals);
            }
        </script>
    </head>
    <body>
        <div class="container">
            <div id="update-weight-container" class="panel panel-default">
                <div class="panel-body">
                    <h1 class="center-header">Enter current weight</h1>
                    <form method="POST" action="<?= $_SERVER['PHP_SELF'] ?>">
                        <label for="weight">Current weight (in lbs): </label>
                        <input type="text" name="weight" /><br />
                        <input type="submit" name="submit" />
                    </form>
                </div>
            </div>
            <div id="chart-container" class="panel panel-default">
                <div class="panel-body">
                    <div id="chart-container-flex">
                        <div id="inner-chart-container">
                            <h1 id="weight-chart-header" class="center-header"></h1>
                            <div id="weight-loss-chart"></div>
                            <h3 id="total-weight-lost" class="center-header"></h3>
                        </div>
                        <div id="outer-rate-container">
                            <h1 id="rate-header">Rate of weight loss</h1>
                            <div id="rate-container">
                                <div class="rate" data-interval-string="day" data-interval="1"></div>
                                <div class="rate" data-interval-string="week" data-interval="7"></div>
                                <div class="rate" data-interval-string="month" data-interval="30"></div>
                                <div class="rate" data-interval-string="year" data-interval="365"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>