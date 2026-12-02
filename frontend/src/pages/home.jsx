
import { Link } from 'react-router-dom'

function Home() {
  return (
    <div className="app">

      <nav className="navbar">
        <div className="logo">
          Intern<span>Connect</span>
        </div>

        <div className="nav-links">
          <Link to="/">Home</Link>
          <a href="#about">About</a>
          <a href="#contact">Contact</a>
        </div>

        <div className="nav-buttons">
          <Link to="/login">
            <button className="login-btn">Login</button>
          </Link>

          <Link to="/register">
            <button className="register-btn">Register</button>
          </Link>
        </div>
      </nav>

      <section className="hero">
        <div className="hero-content">

          <p className="tagline">
            YOUR CAREER JOURNEY STARTS HERE
          </p>

          <h1>
            Connecting Students
            <br />
            To <span>Opportunities.</span>
          </h1>

          <p className="description">
            InternConnect makes it easier for students
            to find industrial attachment opportunities
            and for companies to discover talented
            future professionals.
          </p>

          <div className="hero-buttons">
            <Link to="/login">
              <button className="primary-btn">
                Find Opportunities
              </button>
            </Link>

            <Link to="/register">
              <button className="secondary-btn">
                Post an Opportunity
              </button>
            </Link>
          </div>

        </div>
      </section>

      <section className="features" id="about">
        <h2>Why Choose InternConnect?</h2>

        <div className="feature-container">

          <div className="feature-card">
            <h3>Find Opportunities</h3>
            <p>
              Discover industrial attachment opportunities
              that match your academic interests.
            </p>
          </div>

          <div className="feature-card">
            <h3>Connect With Companies</h3>
            <p>
              Connect with organizations offering
              valuable workplace experience.
            </p>
          </div>

          <div className="feature-card">
            <h3>Manage Applications</h3>
            <p>
              Track your applications and stay updated
              on their progress.
            </p>
          </div>

        </div>
      </section>

      <footer id="contact">
        <p>© 2026 InternConnect. All rights reserved.</p>
      </footer>

    </div>
  )
}

export default Home
