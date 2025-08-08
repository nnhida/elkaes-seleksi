import AWS from 'aws-sdk';

// Initialize AWS SDK clients
const dynamoDB = new AWS.DynamoDB.DocumentClient();
const apigatewaymanagementapi = new AWS.ApiGatewayManagementApi({
  endpoint: 'wss://58jk8f37of.execute-api.us-east-1.amazonaws.com/production/',
});

// Constants
const TABLE_NAME = 'chatDB';

// Lambda handler function
export const handler = async (event) => {
  console.log('Received event:', JSON.stringify(event, null, 2));
  const {
    requestContext: { connectionId, routeKey },
    body,
  } = event;
  const parsedBody = body ? JSON.parse(body) : {};

  switch (routeKey) {
    case '$connect':
      return await handleConnect(connectionId);

    case '$disconnect':
      return await handleDisconnect(connectionId);

    case 'sendMess':
      return await handleSendMessage(connectionId, parsedBody);

    default:
      return { statusCode: 400, body: 'Unrecognized routeKey' };
  }
};

// Handle new connection
async function handleConnect(connectionId) {
  const connectionItem = {
    connectionID: connectionId,
  };

  try {
    await dynamoDB
      .put({
        TableName: TABLE_NAME,
        Item: connectionItem,
      })
      .promise();
    console.log(`Connection established and saved: ${connectionId}`);
  } catch (err) {
    console.error('Error saving connection to DynamoDB', err);
    return { statusCode: 500, body: 'Error saving connection' };
  }

  return {
    statusCode: 200,
    body: JSON.stringify({ connectionId }), // Send connectionId back
  };
}

// Handle disconnection
async function handleDisconnect(connectionId) {
  try {
    await dynamoDB
      .delete({
        TableName: TABLE_NAME,
        Key: {
          connectionID: connectionId,
        },
      })
      .promise();
    console.log(`Disconnected and removed: ${connectionId}`);
  } catch (err) {
    console.error('Error removing connection from DynamoDB', err);
    return { statusCode: 500, body: 'Error removing connection' };
  }

  return { statusCode: 200, body: 'Disconnected' };
}

// Handle sending messages
async function handleSendMessage(connectionId, parsedBody) {
  console.log('Parsed body:', parsedBody);

  const { targetConnectionId, content, sentBy } = parsedBody;

  if (!targetConnectionId || !content || !sentBy) {
    console.error('Invalid message format:', parsedBody);
    return { statusCode: 400, body: 'Invalid message format' };
  }

  const postData = JSON.stringify({
    sentBy,
    content,
    timestamp: new Date().toISOString(),
  });

  try {
    await apigatewaymanagementapi
      .postToConnection({
        ConnectionId: targetConnectionId,
        Data: postData,
      })
      .promise();
    console.log(`Message sent to connection ${targetConnectionId}`);
  } catch (err) {
    if (err.statusCode === 410) {
      console.log(`Found stale connection, deleting ${targetConnectionId}`);
      await dynamoDB
        .delete({
          TableName: TABLE_NAME,
          Key: {
            connectionID: targetConnectionId,
          },
        })
        .promise();
    } else {
      console.error('Error sending message:', err);
      return { statusCode: 500, body: 'Error sending message' };
    }
  }

  return { statusCode: 200, body: 'Message sent successfully' };
}
