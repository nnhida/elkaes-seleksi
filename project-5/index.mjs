import AWS from 'aws-sdk';

// Initialize DynamoDB Document Client and API Gateway Management API
const docClient = new AWS.DynamoDB.DocumentClient();
const apiGatewayManagementApi = new AWS.ApiGatewayManagementApi({
  endpoint: 'wss://xfb8zlnlhe.execute-api.us-east-1.amazonaws.com/production/',
});

// Set the table name for DynamoDB
const TABLE_NAME = 'chat-app'; // Replace with your actual DynamoDB table name

export const handler = async (event) => {
  const { requestContext, body } = event;
  const connectionId = requestContext.connectionId;

  switch (requestContext.routeKey) {
    case '$connect':
      return await handleConnect(connectionId);
    case '$disconnect':
      return await handleDisconnect(connectionId);
    case 'sendMessage':
      return await handleSendMessage(connectionId, JSON.parse(body));
    default:
      return { statusCode: 400, body: 'Unsupported route' };
  }
};

// Function to handle new connections
const handleConnect = async (connectionId) => {
  await docClient
    .put({
      TableName: TABLE_NAME,
      Item: {
        connectionId,
        roomId: 'defaultRoom', // You can customize the room ID if needed
        timeStamp: new Date().toISOString(),
      },
    })
    .promise();

  console.log(`Connection established: ${connectionId}`);
  return { statusCode: 200, body: 'Connected.' };
};

// Function to handle disconnections
const handleDisconnect = async (connectionId) => {
  await docClient
    .delete({
      TableName: TABLE_NAME,
      Key: { connectionId },
    })
    .promise();

  console.log(`Disconnected: ${connectionId}`);
  return { statusCode: 200, body: 'Disconnected.' };
};

// Function to handle sending messages
const handleSendMessage = async (connectionId, message) => {
  const { roomId, content } = message; // Assuming message has roomId and content fields

  // Here you can handle message storage, broadcasting, etc.
  // For example, you could save the message to DynamoDB
  await docClient
    .put({
      TableName: TABLE_NAME,
      Item: {
        roomId,
        message: content,
        timeStamp: new Date().toISOString(),
      },
    })
    .promise();

  // Send the message to all connections in the room
  const connections = await getConnections(roomId);
  const sendMessagesPromises = connections.map((conn) => {
    return apiGatewayManagementApi
      .postToConnection({
        ConnectionId: conn.connectionId,
        Data: JSON.stringify({ roomId, content }),
      })
      .promise();
  });

  await Promise.all(sendMessagesPromises);
  return { statusCode: 200, body: 'Message sent.' };
};

// Function to get all active connections in a room
const getConnections = async (roomId) => {
  const params = {
    TableName: TABLE_NAME,
    // This assumes you have a way to query connections by roomId
    // For simplicity, this example does not implement room-based filtering
  };

  const result = await docClient.scan(params).promise();
  return result.Items.filter((item) => item.roomId === roomId);
};
