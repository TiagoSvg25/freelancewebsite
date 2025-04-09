-- User Roles: client, seller, admin are modeled via userStatus + isAdmin flag
CREATE TABLE User (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    username TEXT UNIQUE NOT NULL,
    birthDay DATE,
    email TEXT UNIQUE NOT NULL,
    passwordHash TEXT NOT NULL,
    profileImage TEXT,
    country TEXT,
    phoneNumber TEXT,
    userStatus TEXT CHECK (userStatus IN ('client', 'seller', 'admin')) NOT NULL DEFAULT 'client',
    isAdmin INTEGER CHECK (isAdmin IN (0, 1)) DEFAULT 0,
    currency TEXT
);

CREATE TABLE Categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL
);

CREATE TABLE Tags (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    category INTEGER,
    FOREIGN KEY (category) REFERENCES Categories(id)
);

CREATE TABLE Service (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    seller INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT,
    price REAL NOT NULL,
    category INTEGER,
    deliverTime INTEGER,
    FOREIGN KEY (seller) REFERENCES User(id),
    FOREIGN KEY (category) REFERENCES Categories(id)
);

CREATE TABLE ServiceTags (
    service INTEGER NOT NULL,
    tag INTEGER NOT NULL,
    PRIMARY KEY (service, tag),
    FOREIGN KEY (service) REFERENCES Service(id),
    FOREIGN KEY (tag) REFERENCES Tags(id)
);

CREATE TABLE ServiceOrder (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service INTEGER NOT NULL,
    buyer INTEGER NOT NULL,
    orderStatus TEXT NOT NULL,
    rating INTEGER CHECK (rating BETWEEN 1 AND 5),
    review TEXT,
    FOREIGN KEY (service) REFERENCES Service(id),
    FOREIGN KEY (buyer) REFERENCES User(id)
);

CREATE TABLE Messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user1 INTEGER NOT NULL,
    user2 INTEGER NOT NULL,
    text TEXT NOT NULL,
    timeStamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user1) REFERENCES User(id),
    FOREIGN KEY (user2) REFERENCES User(id)
);