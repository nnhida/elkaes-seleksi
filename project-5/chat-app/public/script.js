let socket;
let connectionId = null;

// Connect button click event
document.getElementById('connectButton').addEventListener('click', () => {
  // Connect to WebSocket
  socket = new WebSocket('wss://58jk8f37of.execute-api.us-east-1.amazonaws.com/production/');

  socket.onopen = () => {
    console.log('WebSocket connection established');
    // Send the connection ID request to Lambda
    socket.send(JSON.stringify({ action: 'getConnectionId' }));
  };

  socket.onmessage = (event) => {
    const data = JSON.parse(event.data);
    console.log('Raw event data:', data);

    if (data.message === 'Forbidden') {
      console.log('Access denied: Unauthorized.');
    } else if (data.connectionId) {
      connectionId = data.connectionId;
      document.getElementById('connectionIdDisplay').textContent = `Connection ID: ${connectionId}`;
    } else {
      console.log('Received unexpected data:', data);
    }
  };

  socket.onerror = (error) => {
    console.log('WebSocket error:', error);
  };

  socket.onclose = () => {
    console.log('WebSocket connection closed');
    if (connectionId) {
      // Explicitly send disconnect message when closing WebSocket connection
      socket.send(JSON.stringify({ action: 'disconnect', connectionId }));
    }
  };
});

// Send button click event
document.getElementById('chatSendButton').addEventListener('click', sendMessage);

// "Enter" key to send message
document.getElementById('chatMessageInput').addEventListener('keydown', (event) => {
  if (event.key === 'Enter') {
    event.preventDefault(); // Prevent form submission
    sendMessage();
  }
});

function sendMessage() {
  const messageInput = document.getElementById('chatMessageInput');
  const recipientInput = document.getElementById('recipientIdInput');
  const message = messageInput.value;
  const recipientId = recipientInput.value;

  if (message && connectionId && recipientId) {
    // Send the message with the recipientId
    socket.send(
      JSON.stringify({
        action: 'sendMessage',
        message,
        connectionId,
        targetConnectionId: recipientId,
      })
    );

    // Display sent message in the chat
    displayMessage(message, 'sent');

    // Clear the message input field
    messageInput.value = '';
  } else {
    console.log('Please enter a message and make sure you are connected.');
  }
}

function displayMessage(message, type) {
  const messagesContainer = document.getElementById('messagesContainer');
  const messageElement = document.createElement('div');
  messageElement.textContent = message;
  messageElement.classList.add(type); // 'sent' or 'received'
  messagesContainer.appendChild(messageElement);

  // Scroll to the bottom of the messages container
  messagesContainer.scrollTop = messagesContainer.scrollHeight;
}

// Event for when user enters a recipient ID
document.getElementById('recipientIdInput').addEventListener('input', (event) => {
  const recipientId = event.target.value;
  console.log(`Recipient ID: ${recipientId}`);
  // Use the recipientId as needed (e.g., to send messages to a specific user)
});
