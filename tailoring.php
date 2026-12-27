
 <!-- Change these paths to point to your own header and footer files. -->

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Beauty Parlour &amp; Salon Training</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./css/course.css">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.9.0/fonts/remixicon.css" rel="stylesheet" />
</head>
<body class="cp-body">

  <?php 
        include './components/header.html'; 
  ?>

  <main class="cp-page">
    <img class="cp-banner" src="./images/sewing1.png" alt="Women learning to stitch on sewing machines">

    <div class="cp-top">
      <div class="cp-main">
        <div class="cp-intro">
          <a class="cp-back" href="index.php#courses"><span aria-hidden="true">&larr;</span> All courses</a>

          <div class="cp-category">
            <span class="cp-category__icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.1 15.9M14.5 14.5 20 20M8.1 8.1 12 12"/></svg>
            </span>
            <span class="cp-tag">Beauty and Salon</span>
          </div>

          <h1>Beauty Parlour &amp;<br>Salon Training</h1>
          <p class="cp-subtitle">Turn a sewing machine into a steady income</p>
        </div>

        <div class="cp-content">
          <h2>About this course</h2>
          <p class="cp-about">A hands-on program that takes you from threading a needle to running your own boutique. Learn pattern making, cutting, finishing, and the business side of stitching from mentors who have built their own tailoring units.</p>

          <h2>What you&rsquo;ll learn</h2>
          <ul class="cp-learn">
            <li>Machine handling, safety &amp; maintenance</li>
            <li>Measurements, drafting &amp; pattern making</li>
            <li>Cutting, stitching &amp; finishing techniques</li>
            <li>Blouses, kurtas, salwar suits &amp; children&rsquo;s wear</li>
            <li>Pricing, customer handling &amp; boutique setup</li>
          </ul>
        </div>
      </div>

      <aside class="cp-side">
        <section class="cp-card cp-details" aria-label="Course details">
          <dl>
            <div><dt>Approximate duration</dt><dd>6 months</dd></div>
            <div><dt>Weekly commitment</dt><dd>5 hours/week</dd></div>
            <div><dt>Level</dt><dd>Beginner friendly</dd></div>
            <div><dt>Mode</dt><dd>Offline</dd></div>
            <div><dt>Certification</dt><dd>Not Available</dd></div>
          </dl>
          <p class="cp-type"><span>Course Type</span><strong>Free</strong></p>
          <a class="cp-btn cp-btn--pink" href="#join">Enroll Now</a>
        </section>

        <section class="cp-card cp-after">
          <h3>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4l2 6 6 2-6 2-2 6-2-6-6-2 6-2zM19 2v6M16 5h6M19 17v4M17 19h4"/></svg>
            After the course
          </h3>
          <ul>
            <li>Stitch 15+ garment styles independently</li>
            <li>Take customer orders confidently</li>
            <li>Start a home-based tailoring service</li>
          </ul>
        </section>
      </aside>
    </div>

    <section class="cp-join" id="join">
      <h2>Ready to join?</h2>
      <p>Visit our centre or call us &mdash; our team will help<br> you with admission and the next batch dates.</p>
      <!-- Replace with your real phone number -->
      <a class="cp-btn cp-btn--white" href="tel:+910000000000">Call to Enroll</a>
    </section>

    <div class="cp-note">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v6M12 16.5v.5"/></svg>
      <p>Please note that course details are subject to adjustments based on instructor availability. For the most up-to-date schedule or further inquiries, please contact us at <a href="mailto:aft@email.com">aft@email.com</a>.</p>
    </div>
  </main>

   <?php 
        include './components/footer.html'; 
    ?>

  <script src="course.js"></script>
</body>
</html>
