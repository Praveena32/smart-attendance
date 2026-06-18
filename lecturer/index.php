<!DOCTYPE html>
<html lang="en">

<head>
     <!-- character encoding for webpage -->
    <meta charset="UTF-8">

    <!-- makes webpage responsive on mobile devices -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- title shown in browser tab -->
    <title>Lecturer Dashboard - SUAMS</title>

    <!-- bootstrap css framework -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- font awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- custom premium styles -->
    <link href="css_style.css?v=1.1" rel="stylesheet">

    <style>
        /* subject card link styling */
        .subject-card-link {
            background: white;
            border-radius: 12px;
            padding: 30px;
            text-decoration: none;
            display: block;
            position: relative;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        /* hover effect for subject card */
        .subject-card-link:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>

<body
    style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f7fa;">
    <?php
    // include header navigation bar
    include 'header.php';
    ?>

    <?php
    // fetch subjects assigned to lecturer
    
    // sql query to get lecturer subjects
    $subjects_query = "SELECT s.subject_code, s.subject_name 
                       FROM subjects s 
                       JOIN lecturer_subjects ls ON s.subject_code = ls.subject_code 
                       WHERE ls.lecturer_id = '$lecturer_id'
                       ORDER BY s.subject_name ASC";

    // execute query
    $subjects_result = $conn->query($subjects_query);
    ?>

        <!-- main content container -->
    <div style="max-width: 1200px; margin: 0 auto; padding: 20px;">

        <!-- welcome section -->
        <div
            style="display: flex; align-items: center; gap: 20px; padding: 30px; background: white; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);">

            <!-- lecturer icon -->
            <i class="fas fa-chalkboard-teacher" style="font-size: 60px; color: #667eea; flex-shrink: 0;"></i>

            <!-- welcome text content -->
            <div style="flex: 1;">
                <!-- welcome message -->
                <h1 style="font-size: 28px; color: #2c3e50; margin: 0 0 10px 0; font-weight: 600;">Welcome,
                    <?php echo $lecturer_name; ?>!
                </h1>

                 <!-- lecturer instructions -->
                <p style="font-size: 16px; color: #7f8c8d; margin: 0; line-height: 1.6;">
                    Below are all the subjects assigned to you. Click on any subject card to view and manage attendance
                    sessions for that subject.
                </p>
            </div>
        </div>

        <!-- subjects section -->
        <div style="background: white; border-radius: 15px; padding: 30px; box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);">
            <h2
                style="font-size: 28px; color: #2c3e50; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-book" style="color: #667eea;"></i> My Subjects
            </h2>

            <!-- subject cards grid -->
            <div
                style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-top: 20px;">

                <?php
                // color list for subject cards
                $card_colors = [
                    ['border' => '#4A90E2', 'icon' => '#4A90E2'], // Blue
                    ['border' => '#50C878', 'icon' => '#50C878'], // Green
                    ['border' => '#FF9F40', 'icon' => '#FF9F40'], // Orange
                    ['border' => '#9B59B6', 'icon' => '#9B59B6'], // Purple
                    ['border' => '#E74C3C', 'icon' => '#E74C3C'], // Red
                    ['border' => '#1ABC9C', 'icon' => '#1ABC9C']  // Teal
                ];

                // card counter
                $card_index = 0;

                // check if subjects exist
                if ($subjects_result->num_rows > 0):
                    // loop through subjects
                    while ($subject = $subjects_result->fetch_assoc()):
                        // select card color using counter
                        $colors = $card_colors[$card_index % count($card_colors)];
                        ?>

                        <!-- subject card link -->
                        <a href="subject_attendance.php?subject_code=<?php echo $subject['subject_code']; ?>"
                            class="subject-card-link" style="border-left: 5px solid <?php echo $colors['border']; ?>;">

                            <!-- subject icon -->
                            <div style="font-size: 40px; margin-bottom: 15px; color: <?php echo $colors['icon']; ?>;">
                                <i class="fas fa-book"></i>
                            </div>

                            <!-- subject name -->
                            <h3 style="font-size: 22px; font-weight: 600; margin-bottom: 8px; color: #2c3e50;">
                                <?php echo $subject['subject_name']; ?>
                            </h3>

                            <!-- subject code -->
                            <p style="font-size: 14px; color: #95a5a6; margin-bottom: 15px; margin-top: 0;">
                                <?php echo $subject['subject_code']; ?>
                            </p>

                            <!-- arrow indicator -->
                            <div
                                style="position: absolute; bottom: 20px; right: 20px; font-size: 20px; opacity: 0.5; color: <?php echo $colors['icon']; ?>;">
                                <i class="fas fa-arrow-right"></i>
                            </div>
                        </a>

                        <?php
                        // increase card counter
                        $card_index++;
                    endwhile;

                else:
                    // message when no subjects assigned
                    ?>
                    <div style="text-align: center; padding: 60px 20px; color: #7f8c8d; grid-column: 1 / -1;">
                        <i class="fas fa-info-circle" style="font-size: 60px; margin-bottom: 20px; color: #bdc3c7;"></i>
                        <p style="font-size: 18px;">You have not been assigned any subjects yet. Please contact the
                            administrator.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </div>

    <?php
     // include footer section
    include 'footer.php';
    ?>
</body>

</html>