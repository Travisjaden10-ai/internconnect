

import { useEffect, useState } from "react";

function CompanyApplications() {
    const [applications, setApplications] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    const [updatingId, setUpdatingId] = useState(null);
    const [message, setMessage] = useState("");

    const fetchApplications = async () => {
        try {
            const response = await fetch(
                "http://localhost/internconnect/backend/api/get_company_applications.php",
                {
                    credentials: "include"
                }
            );

            const data = await response.json();

            if (response.ok && data.success) {
                setApplications(data.applications);
                setError("");
            } else {
                setError(data.message || "Unable to load applications.");
            }
        } catch (err) {
            console.error(err);
            setError("Something went wrong while loading applications.");
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchApplications();
    }, []);

    // Accept or reject an application
    const handleStatusUpdate = async (applicationId, status) => {
        const confirmed = window.confirm(
            `Are you sure you want to ${status} this application?`
        );

        if (!confirmed) return;

        setUpdatingId(applicationId);
        setMessage("");

        try {
            const response = await fetch(
                "http://localhost/internconnect/backend/api/update_application_status.php",
                {
                    method: "POST",
                    credentials: "include",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify({
                        application_id: applicationId,
                        status: status
                    })
                }
            );

            const data = await response.json();

            if (response.ok && data.success) {
                setApplications(prev =>
                    prev.map(application =>
                        application.application_id === applicationId
                            ? { ...application, status: status }
                            : application
                    )
                );

                setMessage(data.message);
            } else {
                setMessage(data.message || "Unable to update application.");
            }
        } catch (err) {
            console.error(err);
            setMessage("Unable to connect to the server.");
        } finally {
            setUpdatingId(null);
        }
    };

    if (loading) {
        return <div className="dashboard-page">Loading applications...</div>;
    }

    if (error) {
        return <div className="dashboard-page">{error}</div>;
    }

    return (
        <div className="dashboard-page" style={{ padding: "30px" }}>
            <h1>Student Applications</h1>

            {message && (
                <p className="form-message">{message}</p>
            )}

            {applications.length === 0 ? (
                <p>No applications have been received yet.</p>
            ) : (
                applications.map(application => (
                    <div
                        key={application.application_id}
                        className="dashboard-card"
                        style={{
                            padding: "20px",
                            marginBottom: "20px"
                        }}
                    >
                        <h2>{application.full_name}</h2>

                        <p><strong>Email:</strong> {application.email}</p>
                        <p><strong>Phone:</strong> {application.phone || "Not provided"}</p>
                        <p><strong>Registration Number:</strong> {application.registration_number || "Not provided"}</p>
                        <p><strong>Institution:</strong> {application.institution || "Not provided"}</p>
                        <p><strong>Programme:</strong> {application.degree_program || "Not provided"}</p>
                        <p><strong>Study Year:</strong> {application.study_year || "Not provided"}</p>

                        <hr />

                        <h3>Vacancy Applied For</h3>
                        <p>{application.vacancy_title}</p>

                        <h3>Cover Letter</h3>
                        <p>{application.cover_letter}</p>

                        <p>
                            <strong>Application Date:</strong>{" "}
                            {application.applied_at}
                        </p>

                        <p>
                            <strong>Status:</strong>{" "}
                            {application.status.toUpperCase()}
                        </p>

                        <p>
                            <strong>CV:</strong>{" "}
                            {application.cv_path ? (
                                <a
                                    href={`http://localhost/internconnect/backend/${application.cv_path}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    View / Download CV
                                </a>
                            ) : (
                                "No CV uploaded"
                            )}
                        </p>

                        <hr />

                        <h3>Application Decision</h3>

                        {application.status === "pending" ? (
                            <div style={{ display: "flex", gap: "10px" }}>
                                <button
                                    className="auth-btn"
                                    onClick={() =>
                                        handleStatusUpdate(
                                            application.application_id,
                                            "accepted"
                                        )
                                    }
                                    disabled={updatingId === application.application_id}
                                >
                                    {updatingId === application.application_id
                                        ? "Updating..."
                                        : "Accept"}
                                </button>

                                <button
                                    className="auth-btn"
                                    onClick={() =>
                                        handleStatusUpdate(
                                            application.application_id,
                                            "rejected"
                                        )
                                    }
                                    disabled={updatingId === application.application_id}
                                >
                                    {updatingId === application.application_id
                                        ? "Updating..."
                                        : "Reject"}
                                </button>
                            </div>
                        ) : (
                            <p>
                                This application has already been {application.status}.
                            </p>
                        )}
                    </div>
                ))
            )}
        </div>
    );
}

export default CompanyApplications;
