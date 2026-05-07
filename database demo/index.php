<!DOCTYPE html>
<html>
<head>
    <title>User Form</title>
</head>
<body>

<h2>User Registration</h2>

<form action="insert.php" method="POST">

    Name: <input type="text" name="name" required><br><br>
    
    Email: <input type="email" name="email" required><br><br>
    
    Mobile: <input type="text" name="mobile" required><br><br>
    
    Gender:
    <input type="radio" name="gender" value="Male" required> Male
    <input type="radio" name="gender" value="Female"> Female
    <br><br>

    <button type="submit">Submit</button>

</form>

</body>
</html>