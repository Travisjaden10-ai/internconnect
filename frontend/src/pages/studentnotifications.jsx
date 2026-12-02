

import { useEffect, useState } from 'react';

function StudentNotifications() {
    const [notifications, setNotifications] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    // Fetch student notifications
    const fetchNotifications = async () => {
        try {
            const response = await fetch(
                'http://localhost/internconnect/backend/api/get_student_notifications.php',
                {
                    credentials: 'include'
                }
            );

            const data = await response.json();

            if (data.success) {
                setNotifications(data.notifications);
            } else {
                setError(data.message || 'Failed to load notifications.');
            }
        } catch (err) {
            setError('Could not connect to the server.');
        } finally {
            setLoading(false);
        }
    };

    // Mark notification as read
    const markAsRead = async (notificationId) => {
        try {
            const response = await fetch(
                'http://localhost/internconnect/backend/api/mark_notification_read.php',
                {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        notification_id: notificationId
                    })
                }
            );

            const data = await response.json();

            if (data.success) {
                setNotifications(previous =>
                    previous.map(notification =>
                        Number(notification.id) === Number(notificationId)
                            ? { ...notification, is_read: 1 }
                            : notification
                    )
                );
            } else {
                alert(data.message || 'Could not mark notification as read.');
            }
        } catch (error) {
            alert('Could not connect to the server.');
        }
    };

    useEffect(() => {
        fetchNotifications();
    }, []);

    return (
        <div style={{
            maxWidth: '900px',
            margin: '30px auto',
            padding: '20px'
        }}>

            <h2>My Notifications</h2>

            <p style={{ color: '#555' }}>
                Updates about your internship applications.
            </p>

            {loading && <p>Loading notifications...</p>}

            {error && (
                <p style={{ color: 'red' }}>
                    {error}
                </p>
            )}

            {!loading && !error && notifications.length === 0 && (
                <p style={{ color: '#555' }}>
                    You have no notifications yet.
                </p>
            )}

            {!loading && notifications.map((notification) => (
                <div
                    key={notification.id}
                    style={{
                        padding: '18px',
                        marginBottom: '15px',
                        borderRadius: '8px',
                        border: '1px solid #ddd',
                        backgroundColor: Number(notification.is_read) === 1
                            ? '#fff'
                            : '#eef5ff'
                    }}
                >

                    {/* Notification message */}
                    <p style={{
                        margin: '0 0 10px',
                        color: '#222',
                        fontSize: '16px',
                        fontWeight: '500'
                    }}>
                        {notification.message}
                    </p>

                    {/* Notification date */}
                    <small style={{ color: '#555' }}>
                        {new Date(
                            notification.created_at.replace(' ', 'T')
                        ).toLocaleString()}
                    </small>

                    {/* Read or unread status */}
                    <p style={{
                        marginBottom: 0,
                        fontWeight: 'bold',
                        color: Number(notification.is_read) === 1
                            ? 'green'
                            : '#2563eb'
                    }}>
                        {Number(notification.is_read) === 1
                            ? 'Read'
                            : 'Unread'}
                    </p>

                    {/* Mark as Read button */}
                    {Number(notification.is_read) === 0 && (
                        <button
                            onClick={() => markAsRead(notification.id)}
                            style={{
                                marginTop: '10px',
                                padding: '8px 15px',
                                backgroundColor: '#2563eb',
                                color: 'white',
                                border: 'none',
                                borderRadius: '5px',
                                cursor: 'pointer'
                            }}
                        >
                            Mark as Read
                        </button>
                    )}

                </div>
            ))}

        </div>
    );
}

export default StudentNotifications;
