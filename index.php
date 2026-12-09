<?php
include("database.php");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Student Results Management System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="main">
    <div class="navbar">
      <div class="icon">
        <h2 class="logo">STUDENT RESULTS MANAGEMENT SYSTEM</h2>
      </div>
      <div class="menu">
        <ul>
          <li><a href="#">HOME</a></li>
          <li><a href="#" id="aboutusLink">ABOUT US</a></li>
          <li><a href="#" id="contactLink">CONTACT</a></li>
          <li><a href="#" id="noticeLink">NOTICE</a></li>
          <li class="drop-down">
            <a href="#">LOGIN <i class='bx bxs-down-arrow'></i></a> 
            <ul>
              <li><a href="adminLogin.php">Administrator Login</a></li>
              <li><a href="teacherLogin.php">Teacher Login</a></li>
              <li><a href="studentLogin.php">Student Login</a></li>
            </ul>
          </li>
        </ul>   
      </div>
    </div>

    <div class="Content">
      <h1>Our Achievement</h1>
      <p class="par">
        Our Student Results Management System not only tracks academic performance but also<br>
        highlights the outstanding achievements of our students.<br>
        We believe in encouraging excellence,<br>
        and this system helps showcase the hard work and dedication of our learners.
      </p>
      
    </div>
  </div>

  <!-- ✅ ABOUT US SECTION -->
  <section class="info-section">
    <div class="info-card">
      <h3>MISSION & VISION</h3>
      <p>
        <strong>Vision:</strong><br>
        To empower education through transparent and efficient result tracking for all.<br>
        <strong>Mission:</strong><br>
        To deliver a secure and easy-to-use system for managing and accessing student results.
      </p>
    </div>

    <div class="info-card">
      <h3>GENERAL OBJECTIVE</h3>
      <p>
        The Student Results Management System simplifies result recording and access for students and staff. 
        It ensures data accuracy, security, and transparency while reducing manual work and improving efficiency. 
        The system also supports better academic decisions through timely result updates.
      </p>
    </div>

    <div class="info-card">
      <h3>PHILOSOPHY</h3>
      <p>
        We believe every student deserves quick and clear access to their academic progress. 
        Our system ensures accurate, secure, and transparent result management empowering students, 
        easing administration, and promoting a culture of continuous improvement.
      </p>
    </div>
    
    <div class="info-card">
      <h3>CONTRARY BELIEF</h3>
      <p>
        Some argue that result systems reduce human oversight, risk data errors, and rely too much on technology. 
        Concerns also include privacy issues and unequal access to digital tools across institutions.
      </p>
      
    </div>
  </section>

  <!-- ✅ HERO SECTION -->
  <section class="hero-section">
    <div class="hero-image">
      <img src="2.jpg" alt="Graduate on steps">
    </div>
    <div class="hero-text">
      <h2>
        A College of global excellence in <span>Research, Innovation and Entrepreneurship</span> for development.
      </h2>
      <p>
        Our college has achieved excellence in academics, sports, and cultural events. Students have won awards in inter-college competitions and earned scholarships for higher studies. The college is also recognized for its active community service and outstanding overall performance.
      </p>
    </div>
  </section>

  <!-- ✅ Placeholder for AJAX-loaded notice -->
  <div id="notice-container" class="notice-section"></div>

  <!-- ✅ TEAM SECTION -->
  <section class="team-section">
    <div class="team-card">
      <img src="5.png" alt="Yam Poudel">
      <h3>Yam Poudel</h3>
      <p>Principal</p>
    </div>
    <div class="team-card">
      <img src="circle-photo.png" alt="Usha kandel">
      <h3>Usha kande</h3>
      <p>Vice principal</p>
    </div>
    <div class="team-card">
      <img src="h.png" alt="Neema Poudel">
      <h3>Neema Poudel</h3>
      <p>Head of Department.</p>
    </div>
    <div class="team-card">
      <img src="circle_crop.png" alt="Indu Dhakal">
      <h3>Indu Dhakal</h3>
      <p>Staff</p>
    </div>
  </section>

  <!-- ✅ CONTACT SECTION (dynamic load) -->
  <div id="contact-container" class="contact-section"></div>
  <div class="contact-details" style="text-align:center; padding:40px; background:#f9f9f9; border-top:2px solid #ddd;">
  <h2>Contact Information</h2>
  <p><strong>Email:</strong> info@college.edu.np</p>
  <p><strong>Phone:</strong> +977-9812345678</p>
  <p><strong>Telephone:</strong> 01-4356789</p>
  <p><strong>Location:</strong> lumbini, nawolpur, Nepal</p>
</div>


  <!-- ✅ FOOTER -->
  <div class="footer">
    <p>© All rights reserved | Design by <span>SHAHSI KHADKA, USHA KANDEL</span></p>
  </div>

  <!-- ✅ JavaScript for dynamic sections -->
  <script>
document.addEventListener("DOMContentLoaded", function() {
  const noticeLink = document.getElementById("noticeLink");
  const aboutusLink = document.getElementById("aboutusLink");
  const contactLink = document.getElementById("contactLink");
  const noticeContainer = document.getElementById("notice-container");
  const contactSection = document.querySelector(".contact-details");

  // ✅ NOTICE (still dynamically loaded)
  if (noticeLink && noticeContainer) {
    noticeLink.addEventListener("click", function(e) {
      e.preventDefault();
      noticeContainer.innerHTML = "<p style='text-align:center;color:#007BFF;'>Loading notice...</p>";
      fetch("loadNotice.php")
        .then(response => response.text())
        .then(data => {
          noticeContainer.innerHTML = data;
          window.scrollTo({ top: noticeContainer.offsetTop - 50, behavior: 'smooth' });
        })
        .catch(error => {
          console.error("Error loading notice:", error);
          noticeContainer.innerHTML = "<p style='color:red;text-align:center;'>Failed to load notice.</p>";
        });
    });
  }

  // ✅ ABOUT US scrolls to existing section
  if (aboutusLink) {
    aboutusLink.addEventListener("click", function(e) {
      e.preventDefault();
      const infoSection = document.querySelector(".info-section");
      if (infoSection) {
        window.scrollTo({ top: infoSection.offsetTop - 50, behavior: 'smooth' });
      }
    });
  }

  // ✅ CONTACT scrolls to existing section — not create new one
  if (contactLink && contactSection) {
    contactLink.addEventListener("click", function(e) {
      e.preventDefault();
      window.scrollTo({ top: contactSection.offsetTop - 50, behavior: 'smooth' });
    });
  }
});
</script>

</body>
</html>
